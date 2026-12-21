<?php
include('../db.php');
include('../functions.php');
/**
 * スケジュールのCRUD用API
 */

header('Content-Type: application/json; charset=utf-8');

$res = ['type' => 'fail', 'message' => ''];

try {
  if (!isset($_POST['type'])) {
    throw new Exception("処理種別が指定されていません。");
  }

  $type = $_POST['type'];

  if ($type == 'regist') {
    // スケジュール登録
    $userId = (int)$_POST['created_user_id'];
    $firstDate = $_POST['first_studied_date'];
    $intervals = [
      'second' => isset($_POST['interval_second']) ? (int)$_POST['interval_second'] : 1,
      'third'  => isset($_POST['interval_third']) ? (int)$_POST['interval_third'] : 3,
      'fourth' => isset($_POST['interval_fourth']) ? (int)$_POST['interval_fourth'] : 7,
      'fifth'  => isset($_POST['interval_fifth']) ? (int)$_POST['interval_fifth'] : 14,
    ];

    $dateCounts = getUserScheduledDateCounts($connection, $data_table, $userId);
    $stepDates = calculateStepUpDates($firstDate, $intervals, $dateCounts);
    $noteId = generateNoteId($userId);

    $insertSql = "INSERT INTO " . $data_table . " ("
      . "id, contents, comment, "
      . "first_studied_date, first_studied_done, "
      . "second_studied_date, second_studied_done, "
      . "third_studied_date, third_studied_done, "
      . "fourth_studied_date, fourth_studied_done, "
      . "fifth_studied_date, fifth_studied_done, "
      . "interval_second, interval_third, interval_fourth, interval_fifth, "
      . "created_at, created_user_id"
      . ") VALUES ("
      . ":id, :contents, :comment, "
      . ":first_studied_date, 0, "
      . ":second_studied_date, 0, "
      . ":third_studied_date, 0, "
      . ":fourth_studied_date, 0, "
      . ":fifth_studied_date, 0, "
      . ":interval_second, :interval_third, :interval_fourth, :interval_fifth, "
      . "NOW(), :created_user_id"
      . ")";
    $stmt = $connection->prepare($insertSql);

    $connection->beginTransaction();
    if ($stmt->execute([
      ':id' => $noteId,
      ':contents' => $_POST['contents'],
      ':comment' => $_POST['comment'],
      ':first_studied_date' => $firstDate,
      ':second_studied_date' => $stepDates['second_studied_date'],
      ':third_studied_date' => $stepDates['third_studied_date'],
      ':fourth_studied_date' => $stepDates['fourth_studied_date'],
      ':fifth_studied_date' => $stepDates['fifth_studied_date'],
      ':interval_second' => max(1, $intervals['second']),
      ':interval_third' => max(1, $intervals['third']),
      ':interval_fourth' => max(1, $intervals['fourth']),
      ':interval_fifth' => max(1, $intervals['fifth']),
      ':created_user_id' => $userId,
    ])) {
      $connection->commit();

      $selectStmt = $connection->prepare("SELECT * FROM " . $data_table . " WHERE id = :id AND created_user_id = :created_user_id");
      $selectStmt->execute([':id' => $noteId, ':created_user_id' => $userId]);
      $insertedRow = $selectStmt->fetch(PDO::FETCH_ASSOC);
      $processed = $insertedRow ? getSchedulesArray([$insertedRow]) : [];

      $baseDt = new DateTime($firstDate);
      $adjusted = false;
      foreach (['second', 'third', 'fourth', 'fifth'] as $key) {
        $idealDt = clone $baseDt;
        $idealDt->modify("+" . max(1, (int)$intervals[$key]) . " days");
        if ($stepDates["{$key}_studied_date"] !== $idealDt->format('Y-m-d')) {
          $adjusted = true;
          break;
        }
      }

      $res['type'] = "success";
      $res['request'] = "regist";
      $res['id'] = $noteId;
      $res['adjusted_by_overlap'] = $adjusted;
      if (!empty($processed)) {
        $res['schedule'] = $processed[0];
      }
      $res['message'] = "スケジュール登録を完了";
    } else {
      throw new Exception("登録処理に失敗しました");
    }
  } else if ($type == 'preview_update') {
    // 更新確認ダイアログ用：最適化日程（重複回避あり）と編集日程（重複回避なし）を事前算出
    $noteId = $_POST['id'];
    $userId = (int)$_POST['created_user_id'];

    $selectSql = "SELECT * FROM " . $data_table . " WHERE id = :id AND created_user_id = :created_user_id";
    $selectStmt = $connection->prepare($selectSql);
    $selectStmt->execute([':id' => $noteId, ':created_user_id' => $userId]);
    $current = $selectStmt->fetch(PDO::FETCH_ASSOC);
    if (!$current) {
      throw new Exception("更新対象のスケジュールが見つかりません。");
    }

    $firstDate = isset($_POST['first_studied_date']) ? $_POST['first_studied_date'] : $current['first_studied_date'];
    $intervals = [
      'second' => isset($_POST['interval_second']) ? max(1, (int)$_POST['interval_second']) : (int)$current['interval_second'],
      'third'  => isset($_POST['interval_third']) ? max(1, (int)$_POST['interval_third']) : (int)$current['interval_third'],
      'fourth' => isset($_POST['interval_fourth']) ? max(1, (int)$_POST['interval_fourth']) : (int)$current['interval_fourth'],
      'fifth'  => isset($_POST['interval_fifth']) ? max(1, (int)$_POST['interval_fifth']) : (int)$current['interval_fifth'],
    ];

    $dateCounts = getUserScheduledDateCounts($connection, $data_table, $userId, $noteId);
    $optimized = resolveStepDatesForUpdate($current, $firstDate, $intervals, $dateCounts, true);
    $emptyCounts = [];
    $edited = resolveStepDatesForUpdate($current, $firstDate, $intervals, $emptyCounts, false);

    $res['type'] = "success";
    $res['request'] = "preview_update";
    $res['optimized'] = $optimized;
    $res['edited'] = $edited;
    $res['has_difference'] = ($optimized !== $edited);
  } else if ($type == 'update') {
    // スケジュール更新（いつでも編集可能）
    $noteId = $_POST['id'];
    $userId = (int)$_POST['created_user_id'];
    $updateMode = isset($_POST['update_mode']) ? $_POST['update_mode'] : 'optimized';
    $avoidOverlap = ($updateMode !== 'direct');

    $selectSql = "SELECT * FROM " . $data_table . " WHERE id = :id AND created_user_id = :created_user_id";
    $selectStmt = $connection->prepare($selectSql);
    $selectStmt->execute([':id' => $noteId, ':created_user_id' => $userId]);
    $current = $selectStmt->fetch(PDO::FETCH_ASSOC);
    if (!$current) {
      throw new Exception("更新対象のスケジュールが見つかりません。");
    }

    $firstDate = isset($_POST['first_studied_date']) ? $_POST['first_studied_date'] : $current['first_studied_date'];
    $intervals = [
      'second' => isset($_POST['interval_second']) ? max(1, (int)$_POST['interval_second']) : (int)$current['interval_second'],
      'third'  => isset($_POST['interval_third']) ? max(1, (int)$_POST['interval_third']) : (int)$current['interval_third'],
      'fourth' => isset($_POST['interval_fourth']) ? max(1, (int)$_POST['interval_fourth']) : (int)$current['interval_fourth'],
      'fifth'  => isset($_POST['interval_fifth']) ? max(1, (int)$_POST['interval_fifth']) : (int)$current['interval_fifth'],
    ];

    $datesChanged = ($firstDate !== $current['first_studied_date'])
      || ($intervals['second'] !== (int)$current['interval_second'])
      || ($intervals['third'] !== (int)$current['interval_third'])
      || ($intervals['fourth'] !== (int)$current['interval_fourth'])
      || ($intervals['fifth'] !== (int)$current['interval_fifth']);

    $secondDate = $current['second_studied_date'];
    $thirdDate = $current['third_studied_date'];
    $fourthDate = $current['fourth_studied_date'];
    $fifthDate = $current['fifth_studied_date'];

    if ($datesChanged || isset($_POST['update_mode'])) {
      $dateCounts = $avoidOverlap
        ? getUserScheduledDateCounts($connection, $data_table, $userId, $noteId)
        : [];
      $resolved = resolveStepDatesForUpdate($current, $firstDate, $intervals, $dateCounts, $avoidOverlap);
      $secondDate = $resolved['second_studied_date'];
      $thirdDate  = $resolved['third_studied_date'];
      $fourthDate = $resolved['fourth_studied_date'];
      $fifthDate  = $resolved['fifth_studied_date'];
    }

    $updateSql = "UPDATE " . $data_table . " SET "
      . "contents = :contents, comment = :comment, "
      . "first_studied_date = :first_studied_date, "
      . "second_studied_date = :second_studied_date, "
      . "third_studied_date = :third_studied_date, "
      . "fourth_studied_date = :fourth_studied_date, "
      . "fifth_studied_date = :fifth_studied_date, "
      . "interval_second = :interval_second, "
      . "interval_third = :interval_third, "
      . "interval_fourth = :interval_fourth, "
      . "interval_fifth = :interval_fifth, "
      . "updated_at = NOW(), updated_user_id = :updated_user_id "
      . "WHERE id = :id AND created_user_id = :created_user_id";
    $stmt = $connection->prepare($updateSql);

    $connection->beginTransaction();
    if ($stmt->execute([
      ':id' => $noteId,
      ':contents' => $_POST['contents'],
      ':comment' => $_POST['comment'],
      ':first_studied_date' => $firstDate,
      ':second_studied_date' => $secondDate,
      ':third_studied_date' => $thirdDate,
      ':fourth_studied_date' => $fourthDate,
      ':fifth_studied_date' => $fifthDate,
      ':interval_second' => $intervals['second'],
      ':interval_third' => $intervals['third'],
      ':interval_fourth' => $intervals['fourth'],
      ':interval_fifth' => $intervals['fifth'],
      ':updated_user_id' => $userId,
      ':created_user_id' => $userId,
    ])) {
      $connection->commit();

      $selectStmt->execute([':id' => $noteId, ':created_user_id' => $userId]);
      $updatedRow = $selectStmt->fetch(PDO::FETCH_ASSOC);
      $processed = $updatedRow ? getSchedulesArray([$updatedRow]) : [];

      $baseDt = new DateTime($firstDate);
      $adjusted = false;
      if ($avoidOverlap && ($datesChanged || isset($_POST['update_mode']))) {
        $stepMap = [
          'second' => ['date' => $secondDate, 'done' => (int)$current['second_studied_done']],
          'third'  => ['date' => $thirdDate,  'done' => (int)$current['third_studied_done']],
          'fourth' => ['date' => $fourthDate, 'done' => (int)$current['fourth_studied_done']],
          'fifth'  => ['date' => $fifthDate,  'done' => (int)$current['fifth_studied_done']],
        ];
        foreach ($stepMap as $key => $info) {
          if ($info['done'] !== 0) {
            continue;
          }
          $idealDt = clone $baseDt;
          $idealDt->modify("+" . max(1, (int)$intervals[$key]) . " days");
          if ($info['date'] !== $idealDt->format('Y-m-d')) {
            $adjusted = true;
            break;
          }
        }
      }

      $res['type'] = "success";
      $res['request'] = "update";
      $res['adjusted_by_overlap'] = $adjusted;
      if (!empty($processed)) {
        $res['schedule'] = $processed[0];
      }
      $res['message'] = "スケジュール更新を完了";
    } else {
      throw new Exception("更新処理に失敗しました");
    }
  } else if ($type == 'toggle_done') {
    // 各学習回の実施済チェック切り替え（次回以降の学習予定日は自動更新しない）
    $noteId = $_POST['id'];
    $userId = (int)$_POST['created_user_id'];
    $step = (int)$_POST['step']; // 1〜5
    $done = ((int)$_POST['done'] === 1) ? 1 : 0;

    $stepCols = [
      1 => ['date' => 'first_studied_date',  'done' => 'first_studied_done',  'interval' => null],
      2 => ['date' => 'second_studied_date', 'done' => 'second_studied_done', 'interval' => 'interval_second'],
      3 => ['date' => 'third_studied_date',  'done' => 'third_studied_done',  'interval' => 'interval_third'],
      4 => ['date' => 'fourth_studied_date', 'done' => 'fourth_studied_done', 'interval' => 'interval_fourth'],
      5 => ['date' => 'fifth_studied_date',  'done' => 'fifth_studied_done',  'interval' => 'interval_fifth'],
    ];

    if (!isset($stepCols[$step])) {
      throw new Exception("不正な学習回数が指定されました。");
    }

    $selectSql = "SELECT * FROM " . $data_table . " WHERE id = :id AND created_user_id = :created_user_id";
    $selectStmt = $connection->prepare($selectSql);
    $selectStmt->execute([':id' => $noteId, ':created_user_id' => $userId]);
    $current = $selectStmt->fetch(PDO::FETCH_ASSOC);
    if (!$current) {
      throw new Exception("対象のスケジュールが見つかりません。");
    }

    // 順序チェック：前の回が未実施ならチェック不可、後の回が実施済なら未実施に戻せない
    if ($done === 1 && $step > 1) {
      $prevDoneCol = $stepCols[$step - 1]['done'];
      if ((int)$current[$prevDoneCol] !== 1) {
        throw new Exception("前の回の学習が実施済みでないためチェックできません。");
      }
    }
    if ($done === 0 && $step < 5) {
      $nextDoneCol = $stepCols[$step + 1]['done'];
      if ((int)$current[$nextDoneCol] === 1) {
        throw new Exception("後の回が実施済みのため未実施に戻せません。");
      }
    }

    $targetDoneCol = $stepCols[$step]['done'];
    $updateSql = "UPDATE " . $data_table . " SET "
      . "{$targetDoneCol} = :done, "
      . "updated_at = NOW(), updated_user_id = :updated_user_id "
      . "WHERE id = :id AND created_user_id = :created_user_id";
    $stmt = $connection->prepare($updateSql);

    $connection->beginTransaction();
    if ($stmt->execute([
      ':done' => $done,
      ':updated_user_id' => $userId,
      ':id' => $noteId,
      ':created_user_id' => $userId,
    ])) {
      $connection->commit();

      // 更新後の最新レコードを取得して返す
      $selectStmt->execute([':id' => $noteId, ':created_user_id' => $userId]);
      $updatedRow = $selectStmt->fetch(PDO::FETCH_ASSOC);
      $processed = getSchedulesArray([$updatedRow]);

      $res['type'] = "success";
      $res['message'] = "実施状況を更新しました。";
      $res['schedule'] = $processed[0];
    } else {
      throw new Exception("実施状況の更新に失敗しました。");
    }
  } else if ($type == 'delete') {
    // スケジュール削除
    $soloDeleteSql = (isset($_POST['note_id'])) ? " AND id = :note_id" : "";
    $deleteSql = "DELETE FROM " . $data_table . " WHERE created_user_id = :id" . $soloDeleteSql;
    $stmt = $connection->prepare($deleteSql);

    $connection->beginTransaction();
    $paramArray = [':id' => $_POST["id"]];
    if (isset($_POST['note_id'])) $paramArray[':note_id'] = $_POST['note_id'];
    if ($stmt->execute($paramArray)) {
      $connection->commit();
      $res['type'] = "success";
      $res['message'] = "スケジュールの削除を完了しました。";
    } else {
      throw new Exception("削除処理に失敗しました");
    }
  } else if ($type == 'delete_over60') {
    // スケジュール削除（初回学習日または登録日から60日以上経過した分）
    $idsRaw = isset($_POST['delete_note_ids']) ? $_POST['delete_note_ids'] : '[]';
    $ids = json_decode($idsRaw, true);
    if (!is_array($ids) || count($ids) === 0) {
      throw new Exception("削除対象のIDが指定されていません。");
    }
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $deleteSql = "DELETE FROM " . $data_table . " WHERE id IN ({$placeholders})";
    $params = $ids;
    if (isset($_POST['created_user_id'])) {
      $deleteSql .= " AND created_user_id = ?";
      $params[] = (int)$_POST['created_user_id'];
    }
    $stmt = $connection->prepare($deleteSql);

    $connection->beginTransaction();
    if ($stmt->execute($params)) {
      $connection->commit();
      $res['type'] = "success";
      $res['message'] = "スケジュールの削除を完了しました。";
    } else {
      throw new Exception("削除処理に失敗しました");
    }
  } else if ($type == 'view') {
    // スケジュール詳細取得
    if (empty($_POST['id'])) throw new Exception("IDが指定されていません。");

    $dataGetSql = "SELECT * FROM " . $data_table . " WHERE id = :id";
    $stmt = $connection->prepare($dataGetSql);
    $stmt->execute([':id' => $_POST['id']]);
    $schedule = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($schedule) {
      $processed_schedules = getSchedulesArray([$schedule]);
      $res['type'] = "success";
      $res['message'] = "スケジュール詳細を取得しました。";
      $res['schedule'] = $processed_schedules[0];
    } else {
      throw new Exception("指定されたスケジュールが見つからないか、アクセス権がありません。");
    }
  } else {
    // スケジュール一覧取得
    $dataGetSql = "SELECT * FROM " . $data_table
      . " WHERE created_user_id = :created_user_id ORDER BY first_studied_date DESC, created_at DESC";
    $stmt = $connection->prepare($dataGetSql);
    $stmt->execute([':created_user_id' => $_POST['created_user_id']]);
    $objects = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $requestDate = isset($_POST['request_date']) ? $_POST['request_date'] : null;
    $schedules = getSchedulesArray($objects, $requestDate);

    $res['type'] = "success";
    $res['message'] = "ログインユーザーの登録スケジュールを取得しました。";
    $res['list'] = $schedules;
  }
} catch (Exception $e) {
  if ($connection->inTransaction()) {
    $connection->rollBack();
  }
  $res['type'] = 'fail';
  $res['message'] = $e->getMessage();
}

echo json_encode($res);
exit;
