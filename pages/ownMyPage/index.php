<?php
include("../../server/properties.php");
include("../../server/functions.php");
include("../../server/db.php");
$page_name = "マイページ";

/* セッション開始 */
session_start();
if (!isset($_SESSION["inSession"]) || $_SESSION["contents"] != $contents_name) {
  // 当ページは表示せずログインページに遷移
  header('Location: ../login.php');
  exit;
} else {
  $user = $_SESSION["name"];

  // ログインユーザーが登録したスケジュール一覧を取得
  $dataGetSql = "SELECT * FROM " . $data_table
    . " WHERE created_user_id = :created_user_id ORDER BY first_studied_date DESC, created_at DESC";
  $stmt = $connection->prepare($dataGetSql);
  $stmt->execute([':created_user_id' => $_SESSION['account_id']]);
  $objects = $stmt->fetchAll(PDO::FETCH_ASSOC);

  $schedules = getSchedulesArray($objects);
  $objects = [];
}

?>
<!DOCTYPE html>
<html lang="ja">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content=<?php echo $contents_name . " | " . $page_name ?> />
  <link rel="icon" href=<?php echo '../../images/' . $favicon ?>>
  <title><?php echo $contents_name . " | " . $page_name ?></title>
  <script src="https://cdn.jsdelivr.net/npm/vue@2.6.14/dist/vue.js"></script>
  <?php echo $requiredLinks ?>
  <link rel="stylesheet" href="<?php echo $staticPathFromMypage . '/css/omp_common.css' ?>">
  <link rel="stylesheet" href="<?php echo $staticPathFromMypage . '/css/omp_index_styles.css' ?>">
  <style>
    [v-cloak] {
      /* これを設定してv-showと組み合わせることで、mountedが完了するまで対象のエリアを非表示にできる */
      display: none;
    }
  </style>
</head>

<body>
  <div id="vueArea">
    <!-- Vuetifyコンポーネント適用範囲エリア（<v-app>をグローバルに設定しないとコンポーネントの挙動がおかしくなる） -->
    <v-app>
      <!-- ヘッダーエリア -->
      <header>
        <section id="headerAbove">
          <div id="usersetArea">
            <div class="headerIcon">
              <i class="material-icons" title="ユーザー情報の設定をします" @click="jumpToSettings()">settings</i>
            </div>
          </div>
          <div id="logoArea">
            <img src="<?php echo '../../images/' . $bunner ?>" alt="タイトルロゴ" class="logo">
          </div>
          <div id="logoutArea">
            <div class="headerIcon">
              <i class="material-icons" title="ログアウトします" @click="confirmLogout()">logout</i>
            </div>
          </div>
        </section>
        <section id="headerBottom">
          <p>ログインユーザー: <?php echo $_SESSION['name'] ?></p>
          <p>（ログインID: <?php echo $_SESSION['login_id'] ?>）</p>
        </section>
      </header>

      <!-- 共通クロックエリア -->
      <div id="clockArea"><digi-clock clock-color="#4260ff" /></div>

      <!-- メインエリア -->
      <main v-show="isReady" v-cloak>
        <!-- 表示中コンテンツのタイトル・切替ボタン -->
        <section id="toggleArea">
          <h1 :class="isReady ? 'fader': ''">{{ currentState == 1 ? '学習スケジュール照会' : '学習内容 登録・編集フォーム' }}</h1>
          <button @click="toggleState" :class="['toggle-button', currentState == 1 ? 't-green' : 't-white', isReady ? 'fader': '']">
            {{ currentState == 1 ? '学習内容の登録と編集' : '学習スケジュールの照会' }}
          </button>
        </section>

        <!-- 表示中コンテンツ -->
        <section>
          <div v-show="currentState == 1" class="fader">
            <!-- currentStateが1の場合の表示内容 -->
            <card-sec :border-setting="'1px solid #00bfa5'">
              <template #title><tag-title>Step-Up 学習スケジュール</tag-title></template>
              <template #contents>
                <view-schedules
                  :account_id="form.account_id"
                  :styles="styles"
                  :palette="palette"></view-schedules>
              </template>
            </card-sec>
          </div>
          <div v-show="currentState != 1" class="fader">
            <!-- currentStateが2の場合の表示内容 -->
            <schedule-form
              :forminfo="form"
              :selects="note"
              :styles="palette"
              @send-form="openConfirm"
              @delete-selected="confirmDelete"
              @schedule-updated="onScheduleUpdated"></schedule-form>
            <div align="center">
              <v-btn color="success" v-text="'登録スケジュールをダウンロード'"
                @click="dlScheduleList()" v-if="doneDl == false"></v-btn>
              <v-btn color="error" v-text="'リロード'"
                @click="doReload()" v-if="doneDl == true"></v-btn>
            </div>
          </div>
        </section>

        <!-- 登録確認ダイアログ -->
        <div class="dialogParts">
          <dialog-frame
            :target="dialog.instance.insertUpdateConfirm"
            :title="'登録確認'"
            :contents="dialog.phrase.insertConfirm">
            <v-btn @click="doInsertUpdate('optimized')" :style="palette.brownFront">OK</v-btn>
            <v-btn @click="dialog.instance.insertUpdateConfirm = false" :style="palette.brownBack">キャンセル</v-btn>
          </dialog-frame>
        </div>

        <!-- 更新確認ダイアログ（最適化日程 vs 編集日程の選択） -->
        <div class="dialogParts">
          <dialog-frame
            :target="dialog.instance.updateChoiceConfirm"
            :title="'更新確認'"
            :contents="dialog.phrase.updateChoiceConfirm"
            :max-width="680">
            <v-btn @click="doInsertUpdate('optimized')" :style="palette.brownFront">最適化日程で更新</v-btn>
            <v-btn @click="doInsertUpdate('direct')" :style="palette.blueFront">編集した日程で更新</v-btn>
            <v-btn @click="dialog.instance.updateChoiceConfirm = false" :style="palette.brownBack">キャンセル</v-btn>
          </dialog-frame>
        </div>

        <!-- 登録完了or失敗ダイアログ -->
        <div class="dialogParts">
          <dialog-frame
            :target="dialog.instance.insertComplete"
            :title="dialog.judge.insertComplete ? '登録完了' : 'エラー'"
            :contents="dialog.judge.insertComplete ? dialog.phrase.insertComplete : dialog.phrase.insertFail">
            <v-btn @click="dialog.instance.insertComplete = false" :style="palette.brownFront">OK</v-btn>
          </dialog-frame>
        </div>

        <!-- 更新完了or失敗ダイアログ -->
        <div class="dialogParts">
          <dialog-frame
            :target="dialog.instance.updateComplete"
            :title="dialog.judge.updateComplete ? '更新完了' : 'エラー'"
            :contents="dialog.judge.updateComplete ? dialog.phrase.updateComplete : dialog.phrase.updateFail">
            <v-btn @click="dialog.instance.updateComplete = false" :style="palette.brownFront">OK</v-btn>
          </dialog-frame>
        </div>

        <!-- 削除確認ダイアログ -->
        <div class="dialogParts">
          <dialog-frame :target="dialog.instance.deleteConfirm" :title="'削除確認'" :contents="dialog.phrase.deleteConfirm">
            <v-btn @click="doDelete" :style="palette.brownFront">いいから消せ</v-btn>
            <v-btn @click="dialog.instance.deleteConfirm = false" :style="palette.brownBack">やっぱやめとく</v-btn>
          </dialog-frame>
        </div>

        <!-- 削除完了or失敗ダイアログ -->
        <div class="dialogParts">
          <dialog-frame :target="dialog.instance.deleteComplete" :title="dialog.judge.deleteComplete ? '削除完了' : 'エラー'"
            :contents="dialog.judge.deleteComplete ? dialog.phrase.deleteComplete : dialog.phrase.deleteFail">
            <v-btn @click="dialog.instance.deleteComplete = false" :style="palette.brownFront">OK</v-btn>
          </dialog-frame>
        </div>

        <!-- ログアウト確認ダイアログ -->
        <div class="dialogParts">
          <dialog-frame :target="dialog.instance.logout" :title="'ログアウト確認'" :contents="dialog.phrase.logout">
            <v-btn @click="doLogout" :style="palette.brownFront">OK</v-btn>
            <v-btn @click="dialog.instance.logout = false" :style="palette.brownBack">キャンセル</v-btn>
          </dialog-frame>
        </div>
      </main>
      <hr />

      <!-- フッターエリア -->
      <footer v-show="isReady" v-cloak class="fader">
        <a href="./settings.php">ユーザー情報設定ページ</a>
      </footer>
      <v-app>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/vue@2.x/dist/vue.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/axios/0.18.0/axios.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/vuetify@2.x/dist/vuetify.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.24.0/moment.min.js"></script>
  <script type="module">
    import cardSection from '../../static/js/mod_cardSection.js';
    import colorPalette from '../../static/js/mod_colorPalette.js';
    import commonFunctions from '../../static/js/mod_commonFunctions.js';
    import tagTitle from '../../static/js/mod_tagTitle.js';
    import digiClock from '../../static/js/mod_digiClock.js';
    import dialogFrame from '../../static/js/mod_dialogFrame.js';
    import scheduleEditForm from '../../static/js/mod_scheduleEditForm.js';
    import dataTableForSchedules from '../../static/js/mod_dataTableForSchedules.js';
    import scheduleViewer from '../../static/js/mod_scheduleViewer.js';

    new Vue({
      el: '#vueArea',
      vuetify: new Vuetify(),
      data: function() {
        return {
          currentState: 1,
          dialog: {
            instance: {
              insertUpdateConfirm: false,
              updateChoiceConfirm: false,
              insertComplete: false,
              updateComplete: false,
              deleteConfirm: false,
              deleteComplete: false,
              logout: false,
            },
            judge: {
              insertComplete: false,
              updateComplete: false,
              deleteComplete: false,
            },
            phrase: {
              insertConfirm: "これで登録します。よろしいですか？",
              updateConfirm: "これで更新します。よろしいですか？",
              updateChoiceConfirm: "",
              insertComplete: "登録が完了しました。",
              updateComplete: "更新が完了しました。",
              insertFail: "登録に失敗しました。",
              updateFail: "更新に失敗しました。",
              deleteConfirm: "ホントに削除しますよ？後悔しませんね？",
              deleteComplete: "削除が完了しました。",
              deleteFail: "削除に失敗しました。",
              logout: "ログアウトします。よろしいですか？",
            },
          },
          form: {
            account_id: <?php echo $_SESSION['account_id']; ?>,
            input: {
              id: "",
              first_studied_date: "",
              contents: "",
              comment: "",
              interval_second: 1,
              interval_third: 3,
              interval_fourth: 7,
              interval_fifth: 14,
            },
            type: "update",
          },
          doneDl: false,
          isReady: false,
          note: <?php echo json_encode($schedules) ?>,
          palette: colorPalette,
          styles: {
            alignFlex: 'align-items:center; display:flex;',
            areaMargin: "margin: 1em 0.5em;",
          },
        };
      },
      methods: {
        cancelLogout() {
          this.dialog.instance.logout = false;
        },
        confirmLogout() {
          this.dialog.instance.logout = true;
        },
        confirmDelete(data) {
          this.form.type = 'delete';
          this.form.input.id = data.input.id;
          this.dialog.instance.deleteConfirm = true;
        },
        dlScheduleList() {
          // 登録スケジュール一覧を取得してcsv形式でダウンロードする
          let data = {
            type: 'select',
            created_user_id: this.form.account_id,
          };

          // axiosでPHPのAPIにパラメータを送信する為、次のようにする
          let params = new URLSearchParams();
          Object.keys(data).forEach(function(key) {
            params.append(key, this[key]);
          }, data);

          // ajax通信実行
          axios
            .post('../../server/api/scheduleCRUD.php', params, this.headerObject)
            .then(response => {
              const listRecords = response.data.list;
              const csvContents = this.getCsvContents(listRecords);

              // 登録スケジュール一覧を反映したファイルをダウンロードする
              const fileTitle = `studied-list_${this.getNowDateNum()}.csv`;
              const blob = new Blob([csvContents], {
                type: 'text/csv'
              });
              const url = URL.createObjectURL(blob);
              const a = document.createElement('a');
              a.href = url;
              a.download = fileTitle;
              a.click();

              // ダウンロードボタンを非表示にしてリロードボタンを表示する
              this.doneDl = true;
            }).catch(error => alert("通信に失敗しました。"));
        },
        doDelete() {
          // 入力されている内容を送信する
          let data = {
            type: this.form.type,
            note_id: this.form.input.id,
            id: this.form.account_id,
          };

          // axiosでPHPのAPIにパラメータを送信する為、次のようにする
          let params = new URLSearchParams();
          Object.keys(data).forEach(function(key) {
            params.append(key, this[key]);
          }, data);

          // ajax通信実行
          axios
            .post('../../server/api/scheduleCRUD.php', params, this.headerObject)
            .then(response => {
              this.dialog.instance.deleteConfirm = false;
              this.dialog.judge.deleteComplete = true;
              this.dialog.instance.deleteComplete = true;

              // 登録・更新完了時は3秒後にリロードする
              this.locationReloadLater(response.data.type);
            }).catch(error => alert("通信に失敗しました。"));
        },
        doInsertUpdate(updateMode = 'optimized') {
          let data = {
            type: this.form.type,
            id: this.form.input.id,
            first_studied_date: this.form.input.first_studied_date,
            contents: commonFunctions.processString(this.form.input.contents),
            comment: commonFunctions.processString(this.form.input.comment || ''),
            interval_second: Math.max(1, Number(this.form.input.interval_second) || 1),
            interval_third: Math.max(1, Number(this.form.input.interval_third) || 3),
            interval_fourth: Math.max(1, Number(this.form.input.interval_fourth) || 7),
            interval_fifth: Math.max(1, Number(this.form.input.interval_fifth) || 14),
            created_user_id: this.form.account_id,
          };
          if (this.form.type === 'update') {
            data.update_mode = updateMode;
          }

          let params = new URLSearchParams();
          Object.keys(data).forEach(function(key) {
            params.append(key, this[key]);
          }, data);

          axios
            .post('../../server/api/scheduleCRUD.php', params, this.headerObject)
            .then(response => {
              this.dialog.instance.insertUpdateConfirm = false;
              this.dialog.instance.updateChoiceConfirm = false;
              const resData = response.data || {};
              const isSuccess = (resData.type == 'success');
              const schedule = resData.schedule || null;

              if (isSuccess && schedule) {
                if (resData.request == 'regist') {
                  this.note.unshift(schedule);
                } else {
                  this.onScheduleUpdated(schedule);
                }
              }

              const buildResultMessage = (baseMsg) => {
                if (!schedule) return baseMsg;
                const datesText = `2回目: ${schedule.second_studied_date} / 3回目: ${schedule.third_studied_date} / 4回目: ${schedule.fourth_studied_date} / 5回目: ${schedule.fifth_studied_date}`;
                if (resData.adjusted_by_overlap) {
                  return `${baseMsg}\n※1日3件までの重複回避ルールにより、一部の予定日が後ろに調整されました。\n（${datesText}）`;
                }
                return `${baseMsg}\n（${datesText}）`;
              };

              if (resData.request == 'regist') {
                this.dialog.judge.insertComplete = isSuccess;
                this.dialog.phrase.insertComplete = isSuccess
                  ? buildResultMessage("登録が完了しました。")
                  : (resData.message || "登録に失敗しました。");
                this.dialog.instance.insertComplete = true;
              } else {
                this.dialog.judge.updateComplete = isSuccess;
                this.dialog.phrase.updateComplete = isSuccess
                  ? buildResultMessage("更新が完了しました。")
                  : (resData.message || "更新に失敗しました。");
                this.dialog.instance.updateComplete = true;
              }

              this.locationReloadLater(resData.type);
            }).catch(error => alert("通信に失敗しました。"));
        },
        doLogout() {
          location.href = "../login.php";
        },
        doReload() {
          location.reload();
        },
        escapeCsvCell(value) {
          const str = (value === null || value === undefined) ? '' : String(value);
          // 改行を「\n」記号に、カンマを「&com;」に置換
          let escaped = str
            .replace(/\r\n|\r|\n/g, '\\n')
            .replace(/,/g, '&com;');
          if (escaped.indexOf('"') > -1) {
            escaped = '"' + escaped.replace(/"/g, '""') + '"';
          }
          return escaped;
        },
        getCsvContents(listRecords) {
          let listRows = [];
          listRows.push("学習事項,備考,初回学習日,2回目学習日,3回目学習日,4回目学習日,5回目学習日");

          listRecords.forEach(item => {
            const row = [
              this.escapeCsvCell(item.contents),
              this.escapeCsvCell(item.comment),
              this.escapeCsvCell(item.first_studied_date),
              this.escapeCsvCell(item.second_studied_date),
              this.escapeCsvCell(item.third_studied_date),
              this.escapeCsvCell(item.fourth_studied_date),
              this.escapeCsvCell(item.fifth_studied_date),
            ];
            listRows.push(row.join(','));
          });

          return '\uFEFF' + listRows.join('\n');
        },
        onScheduleUpdated(updated) {
          const idx = this.note.findIndex(item => item.id === updated.id);
          if (idx !== -1) {
            this.$set(this.note, idx, updated);
          }
        },
        getNowDateNum() {
          const date = new Date();
          date.setTime(date.getTime() - date.getTimezoneOffset() * 60 * 1000);
          return date.toISOString().replace(/[T\:\- ]/g, '', ).substring(0, 14);
        },
        getRegistPulldowns() {
          let pdObjects = [];
          const mondaysArray = commonFunctions.getMondayDates();
          mondaysArray.forEach((item) => {
            const daysArrayOfWeek = commonFunctions.getWeekDates(item);
            for (let i = 0; i < 4; i++) {
              let dateIndex = 0;
              if (i == 1) dateIndex = 1;
              if (i == 2) dateIndex = 2;
              if (i == 3) dateIndex = 4;

              let weekday = "（月）";
              if (i == 1) weekday = "（火）";
              if (i == 2) weekday = "（水）";
              if (i == 3) weekday = "（金）";

              pdObjects.push({
                'id_parts': `${item.replaceAll('-','')}0${i+1}`,
                'date': daysArrayOfWeek[dateIndex] + weekday,
              });
            }
          });

          return pdObjects;
        },
        jumpToSettings() {
          location.href = "./settings.php";
        },
        locationReloadLater(status) {
          if (status == 'success') {
            setTimeout(function() {
              location.reload();
            }, 3000);
          }
        },
        openConfirm(data) {
          this.form.type = data.type;
          if (data.type !== 'update') {
            this.dialog.instance.insertUpdateConfirm = true;
            return;
          }

          let params = new URLSearchParams();
          params.append('type', 'preview_update');
          params.append('id', this.form.input.id);
          params.append('created_user_id', this.form.account_id);
          params.append('first_studied_date', this.form.input.first_studied_date);
          params.append('interval_second', Math.max(1, Number(this.form.input.interval_second) || 1));
          params.append('interval_third', Math.max(1, Number(this.form.input.interval_third) || 3));
          params.append('interval_fourth', Math.max(1, Number(this.form.input.interval_fourth) || 7));
          params.append('interval_fifth', Math.max(1, Number(this.form.input.interval_fifth) || 14));

          axios
            .post('../../server/api/scheduleCRUD.php', params, this.headerObject)
            .then(response => {
              const resData = response.data || {};
              if (resData.type !== 'success' || !resData.optimized || !resData.edited) {
                alert(resData.message || "更新日程の計算に失敗しました。");
                return;
              }
              const formatSteps = (s) =>
                `[2回目] ${s.second_studied_date}、[3回目] ${s.third_studied_date}、[4回目] ${s.fourth_studied_date}、[5回目] ${s.fifth_studied_date}`;
              const optimizedStr = formatSteps(resData.optimized);
              const editedStr = formatSteps(resData.edited);

              this.dialog.phrase.updateChoiceConfirm =
                `他の登録済みスケジュールとの日程の兼ね合いを計算すると、最適化されたスケジュールは、\n${optimizedStr}\nとなります。\n（編集内容そのままの日程：${editedStr}）\n\n最適化されたスケジュールではなく、編集された内容で更新しますか？`;
              this.dialog.instance.updateChoiceConfirm = true;
            })
            .catch(() => alert("通信に失敗しました。"));
        },
        toggleState() {
          this.currentState = this.currentState === 1 ? 2 : 1;
        }
      },
      mounted() {
        this.isReady = true;
      }
    });
  </script>
</body>

</html>