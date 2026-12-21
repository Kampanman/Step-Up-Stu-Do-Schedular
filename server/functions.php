<?php

/**
 * PHP関数機能集
 */

// htmlでのエスケープ処理
function h($var)
{
  if (is_array($var)) {
    return array_map('h', $var);
  } else {
    return htmlspecialchars($var, ENT_QUOTES, 'UTF-8');
  }
}

// パスワードのハッシュ化
function hashpass($pass)
{
  // ハッシュ処理の計算コストを指定する
  $options = array('cost' => 10);
  // 方式にPASSWORD_DEFAULTを指定してハッシュ化したパスワードを返す
  return password_hash($pass, PASSWORD_DEFAULT, $options);
}

// 日付文字列（yyyy-MM-dd）を曜日付き（yyyy-MM-dd（曜））に整形する
function formatDateWithWeekday($dateStr)
{
  if (empty($dateStr)) {
    return '';
  }
  $dt = new DateTime($dateStr);
  $weekdays = ["月", "火", "水", "木", "金", "土", "日"];
  $weekday = $weekdays[(int)$dt->format('N') - 1];
  return $dt->format('Y-m-d') . "（{$weekday}）";
}

// ユニークなノートIDを生成する
function generateNoteId($userId)
{
  $userPart = str_pad((string)$userId, 8, '0', STR_PAD_LEFT);
  $datePart = date('YmdHis');
  $randPart = substr(bin2hex(random_bytes(2)), 0, 4);
  return "U{$userPart}_{$datePart}_{$randPart}";
}

// 指定ユーザーの既存学習予定日ごとの件数を集計する（重複回避用・未実施の予定のみカウント）
function getUserScheduledDateCounts($connection, $data_table, $userId, $excludeId = null)
{
  $sql = "SELECT first_studied_date, first_studied_done, "
    . "second_studied_date, second_studied_done, "
    . "third_studied_date, third_studied_done, "
    . "fourth_studied_date, fourth_studied_done, "
    . "fifth_studied_date, fifth_studied_done "
    . "FROM " . $data_table . " WHERE created_user_id = :created_user_id";
  $params = [':created_user_id' => $userId];
  if ($excludeId !== null) {
    $sql .= " AND id != :exclude_id";
    $params[':exclude_id'] = $excludeId;
  }

  $stmt = $connection->prepare($sql);
  $stmt->execute($params);
  $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

  $counts = [];
  $stepPairs = [
    ['date' => 'first_studied_date',  'done' => 'first_studied_done'],
    ['date' => 'second_studied_date', 'done' => 'second_studied_done'],
    ['date' => 'third_studied_date',  'done' => 'third_studied_done'],
    ['date' => 'fourth_studied_date', 'done' => 'fourth_studied_done'],
    ['date' => 'fifth_studied_date',  'done' => 'fifth_studied_done'],
  ];

  foreach ($rows as $row) {
    // 同一レコード内で同じ日付があっても1レコード1件としてカウントする（未実施の予定のみ対象）
    $seenInRow = [];
    foreach ($stepPairs as $pair) {
      if ((int)$row[$pair['done']] !== 0) {
        continue;
      }
      $d = $row[$pair['date']];
      if (!empty($d) && !isset($seenInRow[$d])) {
        $seenInRow[$d] = true;
        $counts[$d] = ($counts[$d] ?? 0) + 1;
      }
    }
  }

  return $counts;
}

// 同じ日に4件以上重ならない直近の日付（3件未満の空き日）を探索して返す
function findNonOverlappingDate($baseDateStr, &$dateCounts)
{
  $dt = new DateTime($baseDateStr);
  // 無限ループ防止のため最大365日先まで探索
  for ($i = 0; $i < 365; $i++) {
    $candidate = $dt->format('Y-m-d');
    if (($dateCounts[$candidate] ?? 0) < 3) {
      $dateCounts[$candidate] = ($dateCounts[$candidate] ?? 0) + 1;
      return $candidate;
    }
    $dt->modify('+1 day');
  }
  $fallback = $dt->format('Y-m-d');
  $dateCounts[$fallback] = ($dateCounts[$fallback] ?? 0) + 1;
  return $fallback;
}

// 初回学習日と各間隔から2回目〜5回目の予定日を算出する（$avoidOverlap=trueで重複回避あり）
function calculateStepUpDates($firstDateStr, $intervals, &$dateCounts, $avoidOverlap = true)
{
  $baseDt = new DateTime($firstDateStr);
  $prevDateStr = $firstDateStr;
  $result = [];

  $keys = ['second', 'third', 'fourth', 'fifth'];
  foreach ($keys as $key) {
    $days = max(1, (int)$intervals[$key]);
    $targetDt = clone $baseDt;
    $targetDt->modify("+{$days} days");

    // 前の回の予定日より後ろになるように補正
    $minNextDt = new DateTime($prevDateStr);
    $minNextDt->modify('+1 day');
    if ($targetDt < $minNextDt) {
      $targetDt = $minNextDt;
    }

    if ($avoidOverlap) {
      $chosen = findNonOverlappingDate($targetDt->format('Y-m-d'), $dateCounts);
    } else {
      $chosen = $targetDt->format('Y-m-d');
    }
    $result["{$key}_studied_date"] = $chosen;
    $prevDateStr = $chosen;
  }

  return $result;
}

// 既存レコードの実施済み状態を保持しつつ、未実施の回のみ再計算した予定日を適用する
function resolveStepDatesForUpdate($current, $firstDateStr, $intervals, &$dateCounts, $avoidOverlap = true)
{
  $recalculated = calculateStepUpDates($firstDateStr, $intervals, $dateCounts, $avoidOverlap);
  $resolved = [];
  foreach (['second', 'third', 'fourth', 'fifth'] as $key) {
    $dateCol = "{$key}_studied_date";
    $doneCol = "{$key}_studied_done";
    $resolved[$dateCol] = ((int)$current[$doneCol] === 0)
      ? $recalculated[$dateCol]
      : $current[$dateCol];
  }
  return $resolved;
}

// スケジュール一覧配列に画面表示用フィールド（曜日付き日付・days_diff等）を付与する
function getSchedulesArray($objects, $referenceDate = null)
{
  $schedules = [];
  $refDt = new DateTime($referenceDate ?: date('Y-m-d'));

  foreach ($objects as $item) {
    $item['first_studied'] = formatDateWithWeekday($item['first_studied_date']);
    $item['second_studied'] = formatDateWithWeekday($item['second_studied_date']);
    $item['third_studied'] = formatDateWithWeekday($item['third_studied_date']);
    $item['fourth_studied'] = formatDateWithWeekday($item['fourth_studied_date']);
    $item['fifth_studied'] = formatDateWithWeekday($item['fifth_studied_date']);

    // 型を整数に正規化
    $item['first_studied_done'] = (int)$item['first_studied_done'];
    $item['second_studied_done'] = (int)$item['second_studied_done'];
    $item['third_studied_done'] = (int)$item['third_studied_done'];
    $item['fourth_studied_done'] = (int)$item['fourth_studied_done'];
    $item['fifth_studied_done'] = (int)$item['fifth_studied_done'];
    $item['interval_second'] = (int)$item['interval_second'];
    $item['interval_third'] = (int)$item['interval_third'];
    $item['interval_fourth'] = (int)$item['interval_fourth'];
    $item['interval_fifth'] = (int)$item['interval_fifth'];

    // 初回学習日と基準日（本日）との差日数を算出（過去なら正、未来なら負）
    $firstDt = new DateTime($item['first_studied_date']);
    $interval = $firstDt->diff($refDt);
    $plusMinus = ($interval->invert) ? -1 : 1;
    $item['days_diff'] = $interval->days * $plusMinus;

    $schedules[] = $item;
  }

  return $schedules;
}
