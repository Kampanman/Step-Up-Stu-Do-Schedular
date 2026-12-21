/**
 * コンポーネント：スケジュール登録・編集エリア用
 */
let scheduleEditForm = Vue.component("schedule-form", {
  template: `<div class="content">
    <card-sec border-setting="1px solid #00bfa5">
      <template #title><tag-title>学習事項入力フォーム</tag-title></template>
      <template #contents>
        <div id="registBtnArea" align="right">
          <v-btn
            :style="palette.blueFront"
            @click="changeForRegist()">新規登録</v-btn>
        </div><br />

        <table-schedules
          :selects="selects"
          :palette="palette"
          :account_id="form.account_id"
          @send-view="reflectObjectForInputForm"
          @send-update="reflectObjectForInputForm"
          @send-delete="reflectObjectForInputForm"
          @schedule-updated="onScheduleUpdated"></table-schedules>

        <!-- 詳細閲覧エリア -->
        <v-app class="transparent fader" v-if="!editable && mode == 'view'">
          <div class="mt-5">
            <v-card-text v-if="viewData.id" class="pa-4">
              <h2 class="mb-4">スケジュール詳細</h2>
              <p><strong>スケジュールID:&nbsp;</strong> {{ viewData.id }}</p>
              <p class="mb-1"><strong>学習した事項</strong></p>
              <pre class="pa-2 detail-box">{{ viewData.contents }}</pre>
              <p class="mt-3 mb-1" v-if="viewData.comment"><strong>具体的な内容（初回〜5回目）</strong></p>
              <pre class="pa-2 detail-box" v-if="viewData.comment">{{ viewData.comment }}</pre>
              <div class="mt-4">
                <p class="mb-2"><strong>学習予定・実施状況</strong></p>
                <ul class="pl-5">
                  <li>初回学習日: {{ viewData.first_studied }}（{{ viewData.first_studied_done == 1 ? '実施済' : '未実施' }}）</li>
                  <li>2回目学習日: {{ viewData.second_studied }}（{{ viewData.second_studied_done == 1 ? '実施済' : '未実施' }}）</li>
                  <li>3回目学習日: {{ viewData.third_studied }}（{{ viewData.third_studied_done == 1 ? '実施済' : '未実施' }}）</li>
                  <li>4回目学習日: {{ viewData.fourth_studied }}（{{ viewData.fourth_studied_done == 1 ? '実施済' : '未実施' }}）</li>
                  <li>5回目学習日: {{ viewData.fifth_studied }}（{{ viewData.fifth_studied_done == 1 ? '実施済' : '未実施' }}）</li>
                </ul>
              </div>
            </v-card-text>
          </div>
        </v-app>

        <!-- 登録・編集フォームエリア -->
        <v-app class="transparent" v-if="editable">
          <div id="selectorArea" :style="ownStyles.areaMargin">
            <v-row>
              <v-col cols="12" sm="6" md="4">
                <v-menu
                  v-model="dateMenu"
                  :close-on-content-click="false"
                  transition="scale-transition"
                  offset-y
                  min-width="auto"
                >
                  <template v-slot:activator="{ on, attrs }">
                    <v-text-field
                      v-model="form.input.first_studied_date"
                      label="初回学習日（必須）"
                      prepend-icon="mdi-calendar"
                      readonly
                      outlined
                      v-bind="attrs"
                      v-on="on"
                      :hint="'選択可能範囲: ' + minSelectableDate + ' 〜 ' + maxSelectableDate"
                      persistent-hint
                    ></v-text-field>
                  </template>
                  <v-date-picker
                    v-model="form.input.first_studied_date"
                    :min="minSelectableDate"
                    :max="maxSelectableDate"
                    locale="ja-jp"
                    @input="dateMenu = false"
                  ></v-date-picker>
                </v-menu>
              </v-col>
            </v-row>
          </div>

          <div id="intervalsArea" :style="ownStyles.areaMargin">
            <p class="subtitle-2 mb-2">復習間隔設定（初回学習日からの日数：デフォルト +1, +3, +7, +14日）</p>
            <v-row dense>
              <v-col cols="6" sm="3">
                <v-text-field
                  type="number"
                  min="1"
                  outlined
                  dense
                  label="2回目（+日数）"
                  v-model.number="form.input.interval_second"
                ></v-text-field>
              </v-col>
              <v-col cols="6" sm="3">
                <v-text-field
                  type="number"
                  min="1"
                  outlined
                  dense
                  label="3回目（+日数）"
                  v-model.number="form.input.interval_third"
                ></v-text-field>
              </v-col>
              <v-col cols="6" sm="3">
                <v-text-field
                  type="number"
                  min="1"
                  outlined
                  dense
                  label="4回目（+日数）"
                  v-model.number="form.input.interval_fourth"
                ></v-text-field>
              </v-col>
              <v-col cols="6" sm="3">
                <v-text-field
                  type="number"
                  min="1"
                  outlined
                  dense
                  label="5回目（+日数）"
                  v-model.number="form.input.interval_fifth"
                ></v-text-field>
              </v-col>
            </v-row>
            <div v-if="form.input.first_studied_date" class="caption grey--text text--darken-2 mt-1">
              予定日目安: 2回目 {{ previewDates.second }} ／ 3回目 {{ previewDates.third }} ／ 4回目 {{ previewDates.fourth }} ／ 5回目 {{ previewDates.fifth }}
              （同日に他の学習事項が4件以上重なる場合は自動で後ろに調整されます）
            </div>
          </div>

          <div id="contentsArea" :style="ownStyles.areaMargin">
            <v-text-field
              type="text"
              outlined
              :label="(mode=='update') ? '学習した事項（編集）' : '学習した事項（必須項目）'"
              v-model="form.input.contents"
              placeholder="学習した事項を1件入力してください（必須項目）"
            ></v-text-field>
          </div>

          <div id="commentsArea" :style="ownStyles.areaMargin">
            <v-textarea
              outlined
              rows="5"
              :label="(mode=='update') ? '具体的な内容（編集）' : '具体的な内容'"
              v-model="form.input.comment"
              placeholder="初回の学習内容のほか、2回目〜5回目の具体的な学習内容も自由に記述してください"
            ></v-textarea>
          </div>

          <div id="doExecuteArea" :style="ownStyles.areaMargin" align="center">
            <v-btn @click="doSending"
              :disabled="!canSubmit"
              :style="palette.brownFront"
              v-if="mode == 'regist'">登録</v-btn>
            <v-btn @click="doSending"
              :disabled="!canSubmit"
              :style="palette.brownFront"
              v-if="mode != 'regist'">更新</v-btn>
            <v-btn @click="doReset" :style="palette.brownBack">リセット</v-btn>
          </div>
        </v-app>
      </template>
    </card-sec>
  </div>`,
  data: function() {
    return {
      dateMenu: false,
      editable: false,
      form: this.forminfo,
      palette: this.styles,
      mode: "update",
      ownStyles: {
        areaMargin: "margin: 1em;",
      },
      viewData: {},
      minSelectableDate: this.calcOffsetMonthDate(-1),
      maxSelectableDate: this.calcOffsetMonthDate(3),
    };
  },
  computed: {
    canSubmit() {
      return Boolean(
        this.form.input.first_studied_date &&
        this.form.input.contents &&
        this.form.input.contents.trim() !== ''
      );
    },
    previewDates() {
      const base = this.form.input.first_studied_date;
      if (!base) {
        return { second: '-', third: '-', fourth: '-', fifth: '-' };
      }
      return {
        second: this.addDays(base, Math.max(1, Number(this.form.input.interval_second) || 1)),
        third: this.addDays(base, Math.max(1, Number(this.form.input.interval_third) || 3)),
        fourth: this.addDays(base, Math.max(1, Number(this.form.input.interval_fourth) || 7)),
        fifth: this.addDays(base, Math.max(1, Number(this.form.input.interval_fifth) || 14)),
      };
    },
  },
  props: {
    forminfo: {
      type: Object,
      required: true
    },
    selects: {
      type: Array,
      required: false,
      default: () => []
    },
    styles: {
      type: Object,
      required: true
    }
  },
  methods: {
    formatDateYmd(dt) {
      const y = dt.getFullYear();
      const m = String(dt.getMonth() + 1).padStart(2, '0');
      const d = String(dt.getDate()).padStart(2, '0');
      return `${y}-${m}-${d}`;
    },
    calcOffsetMonthDate(offsetMonths) {
      const dt = new Date();
      dt.setMonth(dt.getMonth() + offsetMonths);
      return this.formatDateYmd(dt);
    },
    addDays(baseStr, days) {
      const parts = baseStr.split('-').map(Number);
      const dt = new Date(parts[0], parts[1] - 1, parts[2]);
      dt.setDate(dt.getDate() + days);
      return this.formatDateYmd(dt);
    },
    changeForRegist() {
      this.editable = true;
      this.mode = "regist";
      this.form.input.id = "";
      this.doReset();
    },
    doReset() {
      this.form.input.first_studied_date = this.formatDateYmd(new Date());
      this.form.input.contents = "";
      this.form.input.comment = "";
      this.form.input.interval_second = 1;
      this.form.input.interval_third = 3;
      this.form.input.interval_fourth = 7;
      this.form.input.interval_fifth = 14;
    },
    doSending() {
      this.form.type = this.mode;
      this.$emit('send-form', this.form);
    },
    onScheduleUpdated(updated) {
      if (this.viewData && this.viewData.id === updated.id) {
        this.viewData = updated;
      }
      this.$emit('schedule-updated', updated);
    },
    reflectObjectForInputForm(data) {
      this.mode = data.type;
      this.form.input.id = data.id;
      if (data.type == 'update') {
        this.form.input.first_studied_date = data.first_studied_date;
        this.form.input.contents = data.contents;
        this.form.input.comment = data.comment;
        this.form.input.interval_second = data.interval_second || 1;
        this.form.input.interval_third = data.interval_third || 3;
        this.form.input.interval_fourth = data.interval_fourth || 7;
        this.form.input.interval_fifth = data.interval_fifth || 14;
        this.editable = true;
      } else if (data.type == 'delete') {
        this.editable = false;
        this.$emit('delete-selected', this.form);
      } else if (data.type === 'view') {
        this.editable = false;
        this.viewData = {};

        let params = new URLSearchParams();
        params.append('type', 'view');
        params.append('id', data.id);
        params.append('created_user_id', this.form.account_id);

        axios
          .post('../../server/api/scheduleCRUD.php', params)
          .then(response => {
            if (response.data && response.data.type === 'success') {
              this.viewData = response.data.schedule;
            } else {
              alert(response.data.message || "データの取得に失敗しました。");
            }
          }).catch(() => alert("通信に失敗しました。"));
      }
    },
  },
});

export default scheduleEditForm;
