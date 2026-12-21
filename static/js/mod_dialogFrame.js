/**
 * コンポーネント：ダイアログフレーム（通常タイプ）
 */
const dialogFrame = Vue.component('dialog-frame', {
  template: `<div class="dialog">
    <v-container>
      <v-row justify="center">
        <!-- persistentを設定するとモーダルになる -->
        <v-dialog v-model="target" :max-width="maxWidth" persistent>
          <v-card>
            <v-card-title>
              <tag-title>{{ title }}</tag-title>
            </v-card-title><br /><br />
            <v-card-text>
              <p align="center" style="white-space: pre-line;">{{ contents }}</p>
            </v-card-text>
            <v-card-actions>
              <v-spacer></v-spacer>
                <slot />
              <v-spacer></v-spacer>
            </v-card-actions><br />
          </v-card>
        </v-dialog>
      </v-row>
    </v-container>
  </div>`,
  props: {
    target: {},
    title: {},
    contents: {},
    maxWidth: {
      default: 500,
    },
  },
});

export default dialogFrame;