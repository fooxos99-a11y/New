<template>
  <v-container class="py-8">
    <v-row>
      <v-col cols="12">
        <v-card outlined class="pa-6 page-card">
          <div class="d-flex flex-wrap align-center justify-space-between mb-6 page-gap">
            <div>
              <div class="text-overline mb-2">
                الاختبار النهائي
              </div>
              <h1 class="text-h5 font-weight-bold mb-2">
                إدارة أسئلة وإعدادات النهائي
              </h1>
              <p class="text-body-2 text--secondary mb-0">
                هذه الصفحة مربوطة مباشرة مع Laravel API لأسئلة النهائي والإعدادات والنتائج اليدوية.
              </p>
            </div>
            <v-btn v-if="!embedded" text color="primary" :to="{ name: 'dashboard' }">
              رجوع للوحة
            </v-btn>
          </div>

          <v-alert v-if="dashboardError" type="error" outlined class="mb-4">
            {{ dashboardError }}
          </v-alert>

          <v-row>
            <v-col cols="12" md="4">
              <v-card outlined class="pa-4 inner-card mb-4">
                <div class="text-subtitle-1 font-weight-bold mb-3">
                  الفرع
                </div>
                <v-select
                  v-model="selectedBranch"
                  :items="branchOptions"
                  item-text="label"
                  item-value="value"
                  :menu-props="$dropdownMenuProps"
                  dense
                  outlined
                />
                <v-switch
                  v-model="isEnabled"
                  label="تفعيل الاختبار"
                  inset
                />
                <v-text-field
                  v-model="closesAt"
                  label="يغلق في"
                  type="datetime-local"
                  dense
                  outlined
                />
                <v-btn color="primary" block @click="saveSettings">
                  حفظ الإعدادات
                </v-btn>
              </v-card>

              <v-card outlined class="pa-4 inner-card">
                <div class="text-subtitle-1 font-weight-bold mb-3">
                  قالب الإشعار
                </div>
                <v-textarea
                  v-model="notificationTemplate"
                  rows="4"
                  outlined
                />
                <v-btn color="primary" block @click="saveNotificationTemplate">
                  حفظ القالب
                </v-btn>
              </v-card>
            </v-col>

            <v-col cols="12" md="8">
              <v-card outlined class="pa-4 inner-card mb-4">
                <div class="text-subtitle-1 font-weight-bold mb-3">
                  إضافة سؤال جديد
                </div>
                <v-textarea v-model="newQuestion.prompt" label="نص السؤال" rows="3" outlined />
                <v-row>
                  <v-col cols="12" sm="4">
                    <v-select
                      v-model="newQuestion.type"
                      :items="questionTypeOptions"
                      item-text="label"
                      item-value="value"
                      :menu-props="$dropdownMenuProps"
                      label="النوع"
                      dense
                      outlined
                    />
                  </v-col>
                  <v-col cols="12" sm="4">
                    <v-text-field v-model="newQuestion.points" label="الدرجات" type="number" dense outlined />
                  </v-col>
                  <v-col cols="12" sm="4">
                    <v-select
                      v-model="newQuestion.allowFile"
                      :items="allowFileOptions"
                      item-text="label"
                      item-value="value"
                      :menu-props="$dropdownMenuProps"
                      label="رفع ملف"
                      dense
                      outlined
                    />
                  </v-col>
                </v-row>
                <v-text-field
                  v-if="newQuestion.type !== 'text'"
                  v-model="newQuestion.optionsText"
                  label="الخيارات مفصولة بعلامة |"
                  dense
                  outlined
                />
                <v-text-field v-model="newQuestion.correctAnswer" label="الإجابة الصحيحة" dense outlined />
                <div class="d-flex flex-wrap" style="gap: 8px;">
                  <v-btn color="primary" @click="submitQuestion">
                    إضافة السؤال
                  </v-btn>
                  <v-btn text color="secondary" @click="copyQuestions(false)">
                    نسخ للفرع الآخر
                  </v-btn>
                  <v-btn text color="secondary" @click="copyQuestions(true)">
                    نقل للفرع الآخر
                  </v-btn>
                </div>
              </v-card>

              <v-card outlined class="pa-4 inner-card mb-4">
                <div class="text-subtitle-1 font-weight-bold mb-3">
                  الأسئلة الحالية
                </div>
                <div v-if="branchQuestions.length === 0" class="text-body-2 text--secondary">
                  لا توجد أسئلة بعد لهذا الفرع.
                </div>
                <div v-else class="list-grid">
                  <div v-for="question in branchQuestions" :key="question.id" class="list-item">
                    <div class="d-flex flex-wrap align-center justify-space-between mb-2 page-gap">
                      <div class="font-weight-bold">
                        {{ question.prompt }}
                      </div>
                      <v-btn x-small text color="error" @click="removeQuestion(question.id)">
                        حذف
                      </v-btn>
                    </div>
                    <div class="text-caption text--secondary mb-1">
                      {{ question.type }} | {{ question.points }} درجات
                    </div>
                    <div v-if="question.options && question.options.length" class="text-body-2">
                      {{ question.options.join(' | ') }}
                    </div>
                  </div>
                </div>
              </v-card>

              <v-card outlined class="pa-4 inner-card">
                <div class="text-subtitle-1 font-weight-bold mb-3">
                  التقييمات اليدوية
                </div>
                <div v-if="branchSubmissions.length === 0" class="text-body-2 text--secondary">
                  لا توجد نتائج مرسلة لهذا الفرع.
                </div>
                <div v-else class="list-grid">
                  <div v-for="submission in branchSubmissions" :key="submission.id" class="list-item">
                    <div class="font-weight-bold mb-2">
                      {{ submission.studentName }}
                    </div>
                    <div class="text-caption text--secondary mb-3">
                      {{ submission.loginCode }}
                    </div>
                    <v-text-field
                      :value="manualScores[submission.id] ?? submission.manualScore ?? ''"
                      label="الدرجة اليدوية"
                      type="number"
                      dense
                      outlined
                      @input="updateManualScoreDraft(submission.id, $event)"
                    />
                    <v-btn small color="primary" @click="saveManualScore(submission.id)">
                      حفظ الدرجة
                    </v-btn>
                  </div>
                </div>
              </v-card>
            </v-col>
          </v-row>
        </v-card>
      </v-col>
    </v-row>
  </v-container>
</template>

<script>
import { mapActions, mapState } from 'vuex';

const emptyQuestion = () => ({
  prompt: '',
  type: 'multiple',
  optionsText: '',
  allowFile: 'no',
  points: '1',
  correctAnswer: '',
});

export default {
  name: 'AdminFinalExamView',
  props: {
    embedded: {
      type: Boolean,
      default: false,
    },
  },
  data() {
    return {
      selectedBranch: 'male',
      isEnabled: false,
      closesAt: '',
      notificationTemplate: '',
      newQuestion: emptyQuestion(),
      manualScores: {},
      branchOptions: [
        { label: 'معلمين', value: 'male' },
        { label: 'معلمات', value: 'female' },
      ],
      questionTypeOptions: [
        { label: 'اختيارات', value: 'multiple' },
        { label: 'نصي', value: 'text' },
        { label: 'صح وخطأ', value: 'truefalse' },
      ],
      allowFileOptions: [
        { label: 'لا', value: 'no' },
        { label: 'نعم', value: 'yes' },
      ],
    };
  },
  computed: {
    ...mapState(['dashboardSnapshot', 'dashboardError']),
    settings() {
      return this.dashboardSnapshot?.finalExamSettings || {
        male: { isEnabled: false, closesAt: null, notificationTemplate: '' },
        female: { isEnabled: false, closesAt: null, notificationTemplate: '' },
      };
    },
    branchQuestions() {
      return (this.dashboardSnapshot?.finalExamQuestions || []).filter((question) => question.branchCode === this.selectedBranch);
    },
    branchSubmissions() {
      return (this.dashboardSnapshot?.finalExamSubmissions || []).filter((submission) => submission.branchCode === this.selectedBranch);
    },
  },
  watch: {
    selectedBranch: {
      immediate: true,
      handler() {
        this.syncBranchState();
      },
    },
    dashboardSnapshot: {
      deep: true,
      handler() {
        this.syncBranchState();
      },
    },
  },
  created() {
    this.loadDashboardSnapshot();
  },
  methods: {
    ...mapActions([
      'loadDashboardSnapshot',
      'addFinalExamQuestion',
      'deleteFinalExamQuestion',
      'toggleFinalExamEnabled',
      'updateFinalExamNotificationTemplate',
      'copyFinalExamQuestions',
      'setFinalExamManualScore',
    ]),
    syncBranchState() {
      const setting = this.settings[this.selectedBranch] || { isEnabled: false, closesAt: null, notificationTemplate: '' };
      this.isEnabled = !!setting.isEnabled;
      this.closesAt = setting.closesAt ? String(setting.closesAt).slice(0, 16) : '';
      this.notificationTemplate = setting.notificationTemplate || '';
    },
    parseOptions(value) {
      return value.split('|').map((item) => item.trim()).filter(Boolean);
    },
    async saveSettings() {
      try {
        await this.toggleFinalExamEnabled({
          branchCode: this.selectedBranch,
          closesAt: this.isEnabled && this.closesAt ? new Date(this.closesAt).toISOString() : null,
        });
        this.$toast.success('تم حفظ الإعدادات');
      } catch (error) {
        this.$toast.error(error?.response?.data?.message || 'تعذر حفظ الإعدادات');
      }
    },
    async saveNotificationTemplate() {
      try {
        await this.updateFinalExamNotificationTemplate({
          branchCode: this.selectedBranch,
          notificationTemplate: this.notificationTemplate,
        });
        this.$toast.success('تم حفظ القالب');
      } catch (error) {
        this.$toast.error(error?.response?.data?.message || 'تعذر حفظ القالب');
      }
    },
    async submitQuestion() {
      if (!this.newQuestion.prompt.trim()) {
        return;
      }

      try {
        await this.addFinalExamQuestion({
          branchCode: this.selectedBranch,
          prompt: this.newQuestion.prompt.trim(),
          type: this.newQuestion.type,
          options: this.newQuestion.type === 'text' ? [] : this.parseOptions(this.newQuestion.optionsText),
          allowFile: this.newQuestion.allowFile === 'yes',
          points: Number(this.newQuestion.points || 1),
          correctAnswer: this.newQuestion.correctAnswer,
        });
        this.newQuestion = emptyQuestion();
        this.$toast.success('تمت إضافة السؤال');
      } catch (error) {
        this.$toast.error(error?.response?.data?.message || 'تعذر إضافة السؤال');
      }
    },
    async removeQuestion(questionId) {
      try {
        await this.deleteFinalExamQuestion(questionId);
        this.$toast.success('تم حذف السؤال');
      } catch (error) {
        this.$toast.error(error?.response?.data?.message || 'تعذر حذف السؤال');
      }
    },
    async copyQuestions(move) {
      try {
        await this.copyFinalExamQuestions({
          from: this.selectedBranch,
          to: this.selectedBranch === 'male' ? 'female' : 'male',
          move,
        });
        this.$toast.success(move ? 'تم نقل الأسئلة' : 'تم نسخ الأسئلة');
      } catch (error) {
        this.$toast.error(error?.response?.data?.message || 'تعذر تنفيذ العملية');
      }
    },
    updateManualScoreDraft(submissionId, value) {
      this.$set(this.manualScores, submissionId, value);
    },
    async saveManualScore(submissionId) {
      try {
        const raw = this.manualScores[submissionId];
        await this.setFinalExamManualScore({
          submissionId,
          score: raw === '' || raw === undefined ? null : Number(raw),
        });
        this.$toast.success('تم حفظ الدرجة');
      } catch (error) {
        this.$toast.error(error?.response?.data?.message || 'تعذر حفظ الدرجة');
      }
    },
  },
};
</script>

<style scoped>
.page-card {
  border-radius: 24px;
}

.inner-card {
  border-radius: 20px;
}

.list-grid {
  display: grid;
  gap: 12px;
}

.list-item {
  padding: 14px;
  border: 1px solid rgba(15, 23, 42, 0.08);
  border-radius: 16px;
  background: rgba(248, 250, 252, 0.9);
}

.page-gap {
  gap: 12px;
}
</style>