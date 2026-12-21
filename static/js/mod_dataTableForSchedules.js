/**
 * コンポーネント：登録スケジュール一覧データテーブル
 */

let dataTableForSchedules = Vue.component('table-schedules', {
  template: `<div class="tableArea" style="padding:1em">
    <div class="d-flex flex-wrap align-center justify-space-between mb-3">
      <v-switch
        v-model="onlyUnfinished"
        label="未完了のみ表示（今日以前の予定）"
        color="teal"
        hide-details
        class="mt-0 pt-0"
      ></v-switch>
      <div class="caption grey--text text--darken-1 mt-1">
        ※ 黄色ハイライトは本日が学習予定日の項目です
      </div>
    </div>

    <v-card>
      <v-data-table
        :headers="headers"
        :items="filteredItems"
        :items-per-page="10"
        :item-class="getRowClass"
        class="elevation-1"
      >
        <template v-slot:item.id="{ item }">
          <div class="d-flex align-center">
            <span v-text="item.id" class="text-caption"></span>
            &nbsp;
            <i class="material-icons"
              title="スケジュールを閲覧します"
              :style="styles.iconsHover"
              @click="viewSchedule(item.id)"
            >visibility</i>
          </div>
        </template>

        <template v-slot:item.contents="{ item }">
          <div class="contents-cell" :title="item.contents">{{ item.contents }}</div>
        </template>

        <template v-slot:item.first_studied_date="{ item }">
          <div class="d-flex align-center step-date-cell" :class="getDateCellClass(item.first_studied_date, item.first_studied_done)">
            <input
              type="checkbox"
              class="step-checkbox"
              :checked="item.first_studied_done == 1"
              :disabled="isCheckboxDisabled(item, 1)"
              @click.prevent="openToggleConfirm(item, 1)"
            />
            <span>{{ item.first_studied_date }}</span>
          </div>
        </template>

        <template v-slot:item.second_studied_date="{ item }">
          <div class="d-flex align-center step-date-cell" :class="getDateCellClass(item.second_studied_date, item.second_studied_done)">
            <input
              type="checkbox"
              class="step-checkbox"
              :checked="item.second_studied_done == 1"
              :disabled="isCheckboxDisabled(item, 2)"
              @click.prevent="openToggleConfirm(item, 2)"
            />
            <span>{{ item.second_studied_date }}</span>
          </div>
        </template>

        <template v-slot:item.third_studied_date="{ item }">
          <div class="d-flex align-center step-date-cell" :class="getDateCellClass(item.third_studied_date, item.third_studied_done)">
            <input
              type="checkbox"
              class="step-checkbox"
              :checked="item.third_studied_done == 1"
              :disabled="isCheckboxDisabled(item, 3)"
              @click.prevent="openToggleConfirm(item, 3)"
            />
            <span>{{ item.third_studied_date }}</span>
          </div>
        </template>

        <template v-slot:item.fourth_studied_date="{ item }">
          <div class="d-flex align-center step-date-cell" :class="getDateCellClass(item.fourth_studied_date, item.fourth_studied_done)">
            <input
              type="checkbox"
              class="step-checkbox"
              :checked="item.fourth_studied_done == 1"
              :disabled="isCheckboxDisabled(item, 4)"
              @click.prevent="openToggleConfirm(item, 4)"
            />
            <span>{{ item.fourth_studied_date }}</span>
          </div>
        </template>

        <template v-slot:item.fifth_studied_date="{ item }">
          <div class="d-flex align-center step-date-cell" :class="getDateCellClass(item.fifth_studied_date, item.fifth_studied_done)">
            <input
              type="checkbox"
              class="step-checkbox"
              :checked="item.fifth_studied_done == 1"
              :disabled="isCheckboxDisabled(item, 5)"
              @click.prevent="openToggleConfirm(item, 5)"
            />
            <span>{{ item.fifth_studied_date }}</span>
          </div>
        </template>

        <template v-slot:item.change="{ item }">
          <div class="d-flex align-center">
            <i class="material-icons"
              title="フォームにスケジュール情報を反映します"
              :id="'edit_' + item.id"
              :style="styles.iconsHover"
              @click="editSchedule(item.id)">edit</i>
            <i class="material-icons"
              title="選択したスケジュールを削除します"
              :id="'delete_' + item.id"
              :style="styles.iconsHover"
              @click="deleteSchedule(item.id)">delete</i>
          </div>
        </template>
      </v-data-table>
    </v-card>

    <!-- 学習実施状況切り替え確認ダイアログ -->
    <div class="dialogParts intoCard">
      <dialog-frame
        :target="dialog.instance.toggleConfirm"
        :title="'実施状況の確認'"
        :contents="dialog.phrase.toggleConfirm">
        <v-btn @click="executeToggleDone" :style="palette.brownFront">OK</v-btn>
        <v-btn @click="cancelToggleDone" :style="palette.brownBack">キャンセル</v-btn>
      </dialog-frame>
    </div>

    <section id="over60Area" v-if="isExistOver60 == true">
      <div align="center">
        <br />
        <v-btn color="error" @click="openModalOfdeleteOver60Confirm">古いスケジュールの一括削除</v-btn>
      </div>

      <!-- 削除確認ダイアログ -->
      <div class="dialogParts intoCard">
        <dialog-frame :target="dialog.instance.deleteOldsConfirm" :title="'削除確認'" :contents="dialog.phrase.deleteOldsConfirm">
          <v-btn @click="deleteOver60DaysAgo" :style="palette.brownFront">OK</v-btn>
          <v-btn @click="dialog.instance.deleteOldsConfirm = false" :style="palette.brownBack">キャンセル</v-btn>
        </dialog-frame>
      </div>

      <!-- 削除完了or失敗ダイアログ -->
      <div class="dialogParts intoCard">
        <dialog-frame :target="dialog.instance.deleteOldsComplete" :title="dialog.judge.deleteOldsComplete ? '削除完了' : 'エラー'"
          :contents="dialog.judge.deleteOldsComplete ? dialog.phrase.deleteOldsComplete : dialog.phrase.deleteOldsFail">
          <v-btn @click="dialog.instance.deleteOldsComplete = false" :style="palette.brownFront">OK</v-btn>
        </dialog-frame>
      </div>
    </section>
  </div>`,
  data: function () {
    return {
      headerObject: {
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      },
      dialog: {
        instance: {
          deleteOldsConfirm: false,
          deleteOldsComplete: false,
          toggleConfirm: false,
        },
        judge: {
          deleteOldsComplete: false,
        },
        phrase: {
          deleteOldsConfirm: "60日以上前の登録スケジュールを削除します。よろしいですか？",
          deleteOldsComplete: "スケジュールの一括削除が完了しました。",
          deleteOldsFail: "スケジュールを一括削除できませんでした。",
          toggleConfirm: "",
        },
      },
      headers: [
        { text: "スケジュールID", value: "id", align: "start" },
        { text: "学習事項", value: "contents", align: "start" },
        { text: "初回学習日", value: "first_studied_date" },
        { text: "2回目学習日", value: "second_studied_date" },
        { text: "3回目学習日", value: "third_studied_date" },
        { text: "4回目学習日", value: "fourth_studied_date" },
        { text: "5回目学習日", value: "fifth_studied_date" },
        { text: "操作", value: "change", sortable: false, filterable: false }
      ],
      isExistOver60: false,
      items: [],
      onlyUnfinished: false,
      pendingToggle: null,
      styles: {
        iconsHover: "cursor: pointer; margin-right: 0.4em;",
      },
      todayStr: this.getTodayStr(),
    };
  },
  computed: {
    filteredItems() {
      if (!this.onlyUnfinished) {
        return this.items;
      }
      const today = this.todayStr;
      return this.items.filter(item => {
        const steps = [
          { date: item.first_studied_date, done: item.first_studied_done },
          { date: item.second_studied_date, done: item.second_studied_done },
          { date: item.third_studied_date, done: item.third_studied_done },
          { date: item.fourth_studied_date, done: item.fourth_studied_done },
          { date: item.fifth_studied_date, done: item.fifth_studied_done },
        ];
        // 今日以前の予定日で未実施のものが1つでもあれば表示（未来の学習日は対象外）
        return steps.some(s => s.done == 0 && s.date <= today);
      });
    },
  },
  created: function () {
    this.init();
  },
  watch: {
    selects: {
      handler(newVal) {
        this.items = newVal;
        this.getOver60DaysAgo();
      },
      deep: true,
    },
  },
  props: {
    selects: {
      type: Array,
      required: false,
      default: () => []
    },
    palette: {
      type: Object,
      required: true,
    },
    account_id: {
      type: Number,
      required: false,
      default: 0,
    },
  },
  methods: {
    init() {
      this.items = this.selects;
      this.getOver60DaysAgo();
    },
    getTodayStr() {
      const now = new Date();
      const y = now.getFullYear();
      const m = String(now.getMonth() + 1).padStart(2, '0');
      const d = String(now.getDate()).padStart(2, '0');
      return `${y}-${m}-${d}`;
    },
    getRowClass(item) {
      const today = this.todayStr;
      const hasTodayTask = (
        (item.first_studied_done == 0 && item.first_studied_date === today) ||
        (item.second_studied_done == 0 && item.second_studied_date === today) ||
        (item.third_studied_done == 0 && item.third_studied_date === today) ||
        (item.fourth_studied_done == 0 && item.fourth_studied_date === today) ||
        (item.fifth_studied_done == 0 && item.fifth_studied_date === today)
      );
      return hasTodayTask ? 'today-schedule-row' : '';
    },
    getDateCellClass(dateStr, done) {
      if (done == 1) return 'step-done';
      if (dateStr === this.todayStr) return 'step-today';
      if (dateStr < this.todayStr) return 'step-overdue';
      return '';
    },
    isCheckboxDisabled(item, step) {
      const doneFlags = [
        item.first_studied_done == 1,
        item.second_studied_done == 1,
        item.third_studied_done == 1,
        item.fourth_studied_done == 1,
        item.fifth_studied_done == 1,
      ];
      const isCurrentDone = doneFlags[step - 1];
      if (!isCurrentDone && step > 1 && !doneFlags[step - 2]) {
        // 前の回が未実施ならチェック不可
        return true;
      }
      if (isCurrentDone && step < 5 && doneFlags[step]) {
        // 後の回が実施済なら未実施に戻せない
        return true;
      }
      return false;
    },
    openToggleConfirm(item, step) {
      if (this.isCheckboxDisabled(item, step)) return;
      const stepDoneKeys = [
        'first_studied_done',
        'second_studied_done',
        'third_studied_done',
        'fourth_studied_done',
        'fifth_studied_done',
      ];
      const stepNames = ['初回', '2回目', '3回目', '4回目', '5回目'];
      const currentDone = item[stepDoneKeys[step - 1]] == 1;
      const nextDone = currentDone ? 0 : 1;
      const actionLabel = nextDone === 1 ? '実施済' : '未実施';

      this.pendingToggle = {
        id: item.id,
        created_user_id: item.created_user_id || this.account_id,
        step: step,
        done: nextDone,
      };
      this.dialog.phrase.toggleConfirm = `「${item.contents}」の${stepNames[step - 1]}を「${actionLabel}」に変更します。よろしいですか？`;
      this.dialog.instance.toggleConfirm = true;
    },
    cancelToggleDone() {
      this.pendingToggle = null;
      this.dialog.instance.toggleConfirm = false;
    },
    executeToggleDone() {
      if (!this.pendingToggle) return;
      const params = new URLSearchParams();
      params.append('type', 'toggle_done');
      params.append('id', this.pendingToggle.id);
      params.append('created_user_id', this.pendingToggle.created_user_id);
      params.append('step', this.pendingToggle.step);
      params.append('done', this.pendingToggle.done);

      axios
        .post('../../server/api/scheduleCRUD.php', params, this.headerObject)
        .then(response => {
          this.dialog.instance.toggleConfirm = false;
          this.pendingToggle = null;
          if (response.data && response.data.type === 'success' && response.data.schedule) {
            const updated = response.data.schedule;
            const idx = this.items.findIndex(i => i.id === updated.id);
            if (idx !== -1) {
              this.$set(this.items, idx, updated);
            }
            this.$emit('schedule-updated', updated);
          } else {
            alert((response.data && response.data.message) || "更新に失敗しました。");
          }
        })
        .catch(() => {
          this.dialog.instance.toggleConfirm = false;
          this.pendingToggle = null;
          alert("通信に失敗しました。");
        });
    },
    createSendObject(selected_id, type) {
      const selected = this.items.filter(item => item.id == selected_id);
      return Object.assign({ type: type }, selected[0]);
    },
    editSchedule(selected_id) {
      const updateInfo = this.createSendObject(selected_id, 'update');
      this.$emit('send-update', updateInfo);
    },
    viewSchedule(selected_id) {
      const viewInfo = this.createSendObject(selected_id, 'view');
      this.$emit('send-view', viewInfo);
    },
    deleteSchedule(selected_id) {
      const deleteInfo = this.createSendObject(selected_id, 'delete');
      this.$emit('send-delete', deleteInfo);
    },
    openModalOfdeleteOver60Confirm() {
      this.dialog.instance.deleteOldsConfirm = true;
    },
    deleteOver60DaysAgo() {
      const deleteSchedules = this.getOver60DaysAgo();
      const deleteIds = deleteSchedules.map(item => item.id);

      let params = new URLSearchParams();
      params.append('type', 'delete_over60');
      params.append('delete_note_ids', JSON.stringify(deleteIds));
      if (this.account_id) {
        params.append('created_user_id', this.account_id);
      }

      axios
        .post('../../server/api/scheduleCRUD.php', params, this.headerObject)
        .then(response => {
          this.dialog.instance.deleteOldsConfirm = false;
          this.dialog.judge.deleteOldsComplete = (response.data.type == 'success');
          this.dialog.instance.deleteOldsComplete = true;

          if (response.data.type == 'success') {
            setTimeout(function () {
              location.reload();
            }, 3000);
          }
        }).catch(() => alert("通信に失敗しました。"));
    },
    getOver60DaysAgo() {
      const over60s = this.items.filter(item => item.days_diff >= 60).map(item => {
        return { id: item.id, days_diff: item.days_diff };
      });
      this.isExistOver60 = over60s.length > 0;
      return over60s;
    },
  },
});

export default dataTableForSchedules;
