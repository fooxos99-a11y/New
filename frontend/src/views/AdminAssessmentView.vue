<template>
  <div class="legacy-assessment-page">
    <div class="legacy-assessment-page__glow legacy-assessment-page__glow--one" />
    <div class="legacy-assessment-page__glow legacy-assessment-page__glow--two" />

    <v-container class="legacy-assessment-container py-8 py-md-12">
      <div class="legacy-assessment-topbar">
        <v-btn v-if="!embedded" icon outlined class="topbar-back" :to="{ name: 'dashboard' }">
          <v-icon>mdi-arrow-right</v-icon>
        </v-btn>
      </div>

      <header class="legacy-hero-card">
        <div class="legacy-hero-copy">
          <div class="legacy-eyebrow">
            إدارة التقييمات
          </div>
          <h1 class="legacy-hero-title">
            {{ pageTitle }}
          </h1>
          <p class="legacy-hero-text">
            تجربة مطابقة أقرب للواجهة السابقة مع نفس ربط Laravel والبيانات الحالية.
          </p>
        </div>

        <div class="legacy-hero-side">
          <div class="legacy-state-pill" :class="{ 'legacy-state-pill--live': !dashboardLoading }">
            {{ dashboardLoading ? 'جارِ التحديث' : 'البيانات محدثة' }}
          </div>
          <div v-if="!embedded && !isTasksPage" class="assessment-type-switcher">
            <router-link
              v-for="type in ['pre', 'post']"
              :key="type"
              class="assessment-type-switcher__item"
              :class="{ 'assessment-type-switcher__item--active': type === assessmentType }"
              :to="{ name: 'admin-assessment', params: { assessmentType: type } }"
            >
              {{ type === 'pre' ? 'الاختبار القبلي' : 'الاختبار البعدي' }}
            </router-link>
          </div>
        </div>
      </header>

      <v-alert v-if="dashboardError" type="error" outlined class="assessment-alert mt-4">
        {{ dashboardError }}
      </v-alert>

      <section v-if="filteredCourses.length === 0" class="legacy-empty-shell">
        <div class="legacy-empty-card">
          <h2 class="legacy-empty-card__title">
            لا توجد {{ courseEntityLabel }} محددة
          </h2>
          <p class="legacy-empty-card__text">
            هذه الصفحة في التصميم السابق كانت تبدأ بعد اختيار العنصر. أضف {{ courseEntityLabel }} جديدًا أولًا ثم تابع الإدارة بنفس النمط.
          </p>
          <div class="legacy-empty-card__actions">
            <v-btn class="primary-action" depressed @click="createCourseDialog = true">
              إضافة {{ courseEntityLabel }}
            </v-btn>
            <v-btn v-if="!embedded" text class="back-link" :to="{ name: 'dashboard' }">
              الرجوع للوحة
            </v-btn>
          </div>
        </div>
      </section>

      <template v-else>
        <section class="course-rail-section mt-6">
          <div class="section-header-row">
            <div>
              <div class="legacy-eyebrow">
                اختر {{ courseEntityLabel }}
              </div>
              <h2 class="section-title">
                التنقل بين العناصر الحالية
              </h2>
            </div>
            <v-btn class="primary-action" depressed @click="createCourseDialog = true">
              إضافة {{ courseEntityLabel }}
            </v-btn>
          </div>

          <div class="course-rail">
            <button
              v-for="course in filteredCourses"
              :key="course.id"
              type="button"
              class="course-rail-card"
              :class="{ 'course-rail-card--active': course.id === selectedCourseId }"
              @click="selectedCourseId = course.id"
            >
              <div class="course-rail-card__title">
                {{ course.title }}
              </div>
              <div class="course-rail-card__meta">
                <span>{{ course.entityType === 'task' ? 'مهمة' : 'دورة' }}</span>
                <span class="course-rail-card__badge" :class="{ 'course-rail-card__badge--live': course.isActive }">
                  {{ course.isActive ? 'مفعلة' : 'غير مفعلة' }}
                </span>
              </div>
            </button>
          </div>
        </section>

        <section v-if="selectedCourse" class="selected-course-shell mt-6">
          <article class="glass-panel glass-panel--hero">
            <div class="section-header-row section-header-row--wide-gap">
              <div>
                <div class="legacy-eyebrow">
                  {{ courseEntityLabel }} الحالي
                </div>
                <h2 class="section-title">
                  {{ selectedCourse.title }}
                </h2>
                <p class="section-copy mb-0">
                  {{ selectedCourseDescription }}
                </p>
              </div>

              <div class="action-cluster">
                <v-btn class="primary-action" depressed @click="activateSelectedCourse">
                  حفظ التفعيل
                </v-btn>
                <v-btn text color="error" class="ghost-action" @click="removeSelectedCourse">
                  حذف
                </v-btn>
                <v-btn class="icon-circle-btn" depressed @click="questionDialog = true">
                  <v-icon small>mdi-plus</v-icon>
                </v-btn>
              </div>
            </div>

            <div class="metrics-grid">
              <div class="metric-card">
                <div class="metric-card__label">
                  عدد الأسئلة
                </div>
                <div class="metric-card__value">
                  {{ selectedQuestions.length }}
                </div>
              </div>
              <div class="metric-card">
                <div class="metric-card__label">
                  حالة العنصر
                </div>
                <div class="metric-card__value metric-card__value--small">
                  {{ selectedCourse.isActive ? 'مفعّل' : 'غير مفعّل' }}
                </div>
              </div>
              <div class="metric-card metric-card--toggles">
                <div class="toggle-stack">
                  <div class="toggle-stack__row">
                    <span>القبلي</span>
                    <v-switch v-model="courseToggles.pre" hide-details inset class="toggle-switch" />
                  </div>
                  <div class="toggle-stack__row">
                    <span>البعدي</span>
                    <v-switch v-model="courseToggles.post" hide-details inset class="toggle-switch" />
                  </div>
                  <div class="toggle-stack__row">
                    <span>المهام</span>
                    <v-switch v-model="courseToggles.tasks" hide-details inset class="toggle-switch" />
                  </div>
                </div>
              </div>
            </div>
          </article>

          <article class="glass-panel mt-6">
            <div class="section-header-row">
              <div>
                <div class="legacy-eyebrow">
                  الأسئلة الحالية
                </div>
                <h2 class="section-title">
                  بنك الأسئلة
                </h2>
              </div>
              <v-btn class="primary-action" depressed @click="questionDialog = true">
                إضافة سؤال
              </v-btn>
            </div>

            <div v-if="selectedQuestions.length === 0" class="legacy-empty-card legacy-empty-card--inside">
              لا توجد أسئلة لهذا القسم بعد.
            </div>

            <div v-else class="question-stack">
              <div v-for="question in selectedQuestions" :key="question.id" class="question-stack__item">
                <div class="question-stack__topline">
                  <div class="question-stack__prompt">
                    {{ question.prompt }}
                  </div>
                  <v-btn x-small text color="error" @click="removeQuestion(question.id)">
                    حذف
                  </v-btn>
                </div>
                <div class="question-stack__meta">
                  <span>النوع: {{ question.type }}</span>
                  <span>الدرجات: {{ question.points }}</span>
                </div>
                <div v-if="question.options && question.options.length" class="question-stack__options">
                  {{ question.options.join(' | ') }}
                </div>
              </div>
            </div>
          </article>
        </section>
      </template>

      <v-dialog v-model="createCourseDialog" max-width="560" @click:outside="createCourseDialog = false">
        <v-card class="dialog-card pa-5">
          <div class="dialog-card__header">
            <div>
              <div class="legacy-eyebrow mb-1">
                إضافة {{ courseEntityLabel }}
              </div>
              <h3 class="dialog-card__title">
                إنشاء عنصر جديد
              </h3>
            </div>
            <v-btn icon @click="createCourseDialog = false">
              <v-icon>mdi-close</v-icon>
            </v-btn>
          </div>

          <v-text-field v-model="newCourse.title" label="الاسم" dense outlined class="field-spacing" />
          <v-select
            v-if="isTasksPage"
            v-model="newCourse.taskMode"
            :items="taskModeOptions"
            :menu-props="$dropdownMenuProps"
            label="نوع المهمة"
            item-text="label"
            item-value="value"
            dense
            outlined
            class="field-spacing"
          />
          <v-text-field v-model="newCourse.youtubeUrl" label="رابط يوتيوب" dense outlined class="field-spacing" />

          <div class="dialog-card__actions">
            <v-btn text @click="createCourseDialog = false">
              إلغاء
            </v-btn>
            <v-btn class="primary-action" depressed :loading="submittingCourse" @click="submitCourse">
              إضافة
            </v-btn>
          </div>
        </v-card>
      </v-dialog>

      <v-dialog v-model="questionDialog" max-width="760" @click:outside="questionDialog = false">
        <v-card class="dialog-card pa-5">
          <div class="dialog-card__header">
            <div>
              <div class="legacy-eyebrow mb-1">
                إضافة سؤال
              </div>
              <h3 class="dialog-card__title">
                بناء نموذج {{ pageTitle.replace('إدارة ', '') }}
              </h3>
            </div>
            <v-btn icon @click="questionDialog = false">
              <v-icon>mdi-close</v-icon>
            </v-btn>
          </div>

          <v-textarea v-model="newQuestion.prompt" label="نص السؤال" rows="4" outlined class="field-spacing" />

          <div class="dialog-grid">
            <v-select
              v-model="newQuestion.type"
              :items="questionTypeOptions"
              :menu-props="$dropdownMenuProps"
              label="النوع"
              item-text="label"
              item-value="value"
              dense
              outlined
            />
            <v-text-field v-model="newQuestion.points" label="الدرجات" type="number" dense outlined />
            <v-select
              v-model="newQuestion.allowFile"
              :items="allowFileOptions"
              :menu-props="$dropdownMenuProps"
              label="رفع ملف"
              item-text="label"
              item-value="value"
              dense
              outlined
            />
          </div>

          <v-text-field
            v-if="newQuestion.type !== 'text'"
            v-model="newQuestion.optionsText"
            label="الخيارات مفصولة بعلامة |"
            dense
            outlined
            class="field-spacing"
          />
          <v-text-field v-model="newQuestion.correctAnswer" label="الإجابة الصحيحة" dense outlined class="field-spacing" />

          <div class="dialog-card__actions">
            <v-btn text @click="questionDialog = false">
              إلغاء
            </v-btn>
            <v-btn class="primary-action" depressed :disabled="!selectedCourse" @click="submitQuestion">
              إضافة السؤال
            </v-btn>
          </div>
        </v-card>
      </v-dialog>
    </v-container>
  </div>
</template>

<script>
import { mapActions, mapState } from 'vuex';

const emptyCourse = () => ({
  title: '',
  taskMode: 'questions',
  youtubeUrl: '',
});

const emptyQuestion = () => ({
  prompt: '',
  type: 'multiple',
  optionsText: '',
  allowFile: 'no',
  points: '1',
  correctAnswer: '',
});

export default {
  name: 'AdminAssessmentView',
  props: {
    embedded: {
      type: Boolean,
      default: false,
    },
    assessmentTypeOverride: {
      type: String,
      default: '',
    },
  },
  data() {
    return {
      selectedCourseId: '',
      submittingCourse: false,
      createCourseDialog: false,
      questionDialog: false,
      newCourse: emptyCourse(),
      newQuestion: emptyQuestion(),
      courseToggles: {
        pre: true,
        post: true,
        tasks: false,
      },
      taskModeOptions: [
        { label: 'أسئلة', value: 'questions' },
        { label: 'مستند', value: 'document' },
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
    ...mapState(['dashboardSnapshot', 'dashboardLoading', 'dashboardError']),
    assessmentType() {
      const value = this.assessmentTypeOverride || this.$route.params.assessmentType;

      return ['pre', 'post', 'tasks'].includes(value) ? value : 'pre';
    },
    isTasksPage() {
      return this.assessmentType === 'tasks';
    },
    pageTitle() {
      return {
        pre: 'إدارة الاختبار القبلي',
        post: 'إدارة الاختبار البعدي',
        tasks: 'إدارة المهام الأدائية',
      }[this.assessmentType];
    },
    courseEntityLabel() {
      return this.isTasksPage ? 'مهمة' : 'دورة';
    },
    allCourses() {
      return this.dashboardSnapshot?.courses || [];
    },
    filteredCourses() {
      return this.allCourses.filter((course) => this.isTasksPage ? course.entityType === 'task' : course.entityType !== 'task');
    },
    selectedCourse() {
      return this.filteredCourses.find((course) => course.id === this.selectedCourseId) || null;
    },
    selectedQuestions() {
      if (!this.selectedCourse) {
        return [];
      }

      if (this.assessmentType === 'pre') {
        return this.selectedCourse.preQuestions || [];
      }

      if (this.assessmentType === 'post') {
        return this.selectedCourse.postQuestions || [];
      }

      return this.selectedCourse.taskQuestions || [];
    },
    selectedCourseDescription() {
      if (!this.selectedCourse) {
        return 'اختر دورة أو مهمة من القائمة لعرض الأسئلة والتحكم بالتفعيل.';
      }

      return this.selectedCourse.youtubeUrl || 'لا يوجد رابط إضافي.';
    },
  },
  watch: {
    filteredCourses: {
      immediate: true,
      handler(nextCourses) {
        if (!nextCourses.length) {
          this.selectedCourseId = '';
          return;
        }

        if (!nextCourses.some((course) => course.id === this.selectedCourseId)) {
          this.selectedCourseId = nextCourses[0].id;
        }
      },
    },
    selectedCourse: {
      immediate: true,
      handler(course) {
        if (!course) {
          return;
        }

        this.courseToggles = {
          pre: !!course.isPreEnabled,
          post: !!course.isPostEnabled,
          tasks: !!course.isTasksEnabled,
        };
      },
    },
  },
  created() {
    this.loadDashboardSnapshot();
  },
  methods: {
    ...mapActions([
      'loadDashboardSnapshot',
      'addCourse',
      'addQuestion',
      'activateCourse',
      'deleteCourse',
      'deleteQuestion',
    ]),
    parseOptions(text) {
      return text
        .split('|')
        .map((item) => item.trim())
        .filter(Boolean);
    },
    async submitCourse() {
      if (!this.newCourse.title.trim()) {
        return;
      }

      this.submittingCourse = true;

      try {
        const created = await this.addCourse({
          title: this.newCourse.title.trim(),
          entityType: this.isTasksPage ? 'task' : 'course',
          taskMode: this.isTasksPage ? this.newCourse.taskMode : null,
          youtubeUrl: this.newCourse.youtubeUrl.trim(),
        });

        this.selectedCourseId = created.id;
        this.newCourse = emptyCourse();
        this.createCourseDialog = false;
        this.$toast.success('تمت الإضافة بنجاح');
      } catch (error) {
        this.$toast.error(error?.response?.data?.message || 'تعذر إضافة العنصر');
      } finally {
        this.submittingCourse = false;
      }
    },
    async activateSelectedCourse() {
      if (!this.selectedCourse) {
        return;
      }

      try {
        await this.activateCourse({
          courseId: this.selectedCourse.id,
          settings: { ...this.courseToggles },
        });
        this.$toast.success('تم تحديث التفعيل');
      } catch (error) {
        this.$toast.error(error?.response?.data?.message || 'تعذر تحديث التفعيل');
      }
    },
    async removeSelectedCourse() {
      if (!this.selectedCourse) {
        return;
      }

      try {
        await this.deleteCourse(this.selectedCourse.id);
        this.$toast.success('تم حذف العنصر');
      } catch (error) {
        this.$toast.error(error?.response?.data?.message || 'تعذر حذف العنصر');
      }
    },
    async submitQuestion() {
      if (!this.selectedCourse || !this.newQuestion.prompt.trim()) {
        return;
      }

      try {
        await this.addQuestion({
          courseId: this.selectedCourse.id,
          question: {
            assessmentType: this.assessmentType,
            prompt: this.newQuestion.prompt.trim(),
            type: this.newQuestion.type,
            options: this.newQuestion.type === 'text' ? [] : this.parseOptions(this.newQuestion.optionsText),
            allowFile: this.newQuestion.allowFile === 'yes',
            points: Number(this.newQuestion.points || 1),
            correctAnswer: this.newQuestion.correctAnswer,
          },
        });
        this.newQuestion = emptyQuestion();
        this.questionDialog = false;
        this.$toast.success('تمت إضافة السؤال');
      } catch (error) {
        this.$toast.error(error?.response?.data?.message || 'تعذر إضافة السؤال');
      }
    },
    async removeQuestion(questionId) {
      try {
        await this.deleteQuestion(questionId);
        this.$toast.success('تم حذف السؤال');
      } catch (error) {
        this.$toast.error(error?.response?.data?.message || 'تعذر حذف السؤال');
      }
    },
  },
};
</script>

<style scoped>
.legacy-assessment-page {
  position: relative;
  min-height: 100vh;
  overflow: hidden;
  direction: rtl;
  background:
    radial-gradient(circle at top, rgba(16, 185, 129, 0.12), transparent 38%),
    linear-gradient(180deg, #f7fcfb 0%, #eff8f7 100%);
}

.legacy-assessment-page__glow {
  position: absolute;
  border-radius: 999px;
  pointer-events: none;
  filter: blur(18px);
  opacity: 0.5;
}

.legacy-assessment-page__glow--one {
  top: 40px;
  left: 8%;
  width: 260px;
  height: 260px;
  background: radial-gradient(circle, rgba(45, 212, 191, 0.25), transparent 70%);
}

.legacy-assessment-page__glow--two {
  top: 120px;
  right: 4%;
  width: 340px;
  height: 340px;
  background: radial-gradient(circle, rgba(8, 65, 89, 0.12), transparent 70%);
}

.legacy-assessment-container {
  position: relative;
  z-index: 1;
  max-width: 1160px;
}

.legacy-assessment-topbar {
  display: flex;
  justify-content: flex-start;
  margin-bottom: 18px;
}

.topbar-back {
  background: rgba(255, 255, 255, 0.78) !important;
  border-color: rgba(15, 118, 110, 0.15) !important;
}

.legacy-hero-card,
.glass-panel,
.legacy-empty-card,
.dialog-card,
.course-rail-card {
  border: 1px solid rgba(255, 255, 255, 0.82);
  background: rgba(255, 255, 255, 0.9);
  box-shadow: 0 18px 45px rgba(15, 23, 42, 0.05);
  backdrop-filter: blur(10px);
}

.legacy-hero-card {
  display: flex;
  justify-content: space-between;
  gap: 20px;
  border-radius: 32px;
  padding: 28px;
}

.legacy-hero-copy {
  max-width: 720px;
}

.legacy-eyebrow {
  color: #0f766e;
  font-size: 0.82rem;
  font-weight: 800;
  letter-spacing: 0.04em;
}

.legacy-hero-title,
.section-title,
.dialog-card__title,
.legacy-empty-card__title {
  margin: 10px 0 0;
  color: #0f172a;
  font-weight: 800;
  line-height: 1.18;
}

.legacy-hero-title {
  font-size: clamp(2rem, 4vw, 2.85rem);
}

.section-title,
.dialog-card__title,
.legacy-empty-card__title {
  font-size: 1.35rem;
}

.legacy-hero-text,
.section-copy,
.legacy-empty-card__text {
  margin-top: 12px;
  color: #64748b;
  line-height: 1.9;
}

.legacy-hero-side {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 14px;
}

.legacy-state-pill {
  border-radius: 999px;
  padding: 10px 16px;
  background: rgba(148, 163, 184, 0.12);
  color: #475569;
  font-size: 0.82rem;
  font-weight: 700;
}

.legacy-state-pill--live {
  background: rgba(16, 185, 129, 0.12);
  color: #0f766e;
}

.assessment-type-switcher {
  display: inline-flex;
  gap: 8px;
  border-radius: 999px;
  padding: 6px;
  background: rgba(15, 23, 42, 0.04);
}

.assessment-type-switcher__item {
  padding: 10px 16px;
  border-radius: 999px;
  color: #0f172a;
  text-decoration: none;
  font-size: 0.9rem;
  font-weight: 700;
}

.assessment-type-switcher__item--active {
  background: linear-gradient(135deg, #0f766e, #0f5f69);
  color: #fff;
}

.assessment-alert {
  border-radius: 20px;
}

.legacy-empty-shell {
  padding: 40px 0 16px;
}

.legacy-empty-card {
  max-width: 760px;
  margin: 0 auto;
  border-radius: 28px;
  padding: 34px;
  text-align: center;
}

.legacy-empty-card--inside {
  margin: 0;
  max-width: none;
  padding: 24px;
}

.legacy-empty-card__actions,
.dialog-card__actions,
.action-cluster,
.section-header-row {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.course-rail-section,
.selected-course-shell {
  position: relative;
}

.course-rail {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 14px;
  margin-top: 18px;
}

.course-rail-card {
  width: 100%;
  text-align: right;
  border-radius: 24px;
  padding: 18px;
  transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
}

.course-rail-card:hover {
  transform: translateY(-2px);
}

.course-rail-card--active {
  border-color: rgba(15, 118, 110, 0.3);
  background: linear-gradient(180deg, rgba(255, 255, 255, 0.97), rgba(236, 253, 245, 0.96));
  box-shadow: 0 22px 50px rgba(15, 118, 110, 0.08);
}

.course-rail-card__title,
.question-stack__prompt {
  color: #0f172a;
  font-size: 1rem;
  font-weight: 800;
  line-height: 1.8;
}

.course-rail-card__meta,
.question-stack__meta,
.question-stack__options {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  margin-top: 10px;
  color: #64748b;
  font-size: 0.84rem;
}

.course-rail-card__badge {
  padding: 4px 10px;
  border-radius: 999px;
  background: rgba(148, 163, 184, 0.15);
}

.course-rail-card__badge--live {
  background: rgba(16, 185, 129, 0.14);
  color: #0f766e;
}

.glass-panel {
  border-radius: 30px;
  padding: 26px;
}

.glass-panel--hero {
  background:
    radial-gradient(circle at 85% 20%, rgba(45, 212, 191, 0.16), transparent 20%),
    rgba(255, 255, 255, 0.92);
}

.metrics-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 14px;
  margin-top: 22px;
}

.metric-card {
  border-radius: 24px;
  padding: 18px;
  background: rgba(248, 250, 252, 0.88);
  border: 1px solid rgba(148, 163, 184, 0.16);
}

.metric-card__label {
  color: #64748b;
  font-size: 0.82rem;
  font-weight: 700;
}

.metric-card__value {
  margin-top: 10px;
  color: #0f172a;
  font-size: 2rem;
  font-weight: 900;
}

.metric-card__value--small {
  font-size: 1.25rem;
}

.metric-card--toggles {
  padding: 14px 18px;
}

.toggle-stack {
  display: grid;
  gap: 10px;
}

.toggle-stack__row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  color: #0f172a;
  font-weight: 700;
}

.toggle-switch {
  margin: 0;
  padding: 0;
}

.question-stack {
  display: grid;
  gap: 14px;
  margin-top: 18px;
}

.question-stack__item {
  border-radius: 22px;
  padding: 18px;
  background: rgba(255, 255, 255, 0.82);
  border: 1px solid rgba(148, 163, 184, 0.18);
}

.question-stack__topline {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
}

.primary-action {
  background: linear-gradient(135deg, #0f766e, #0f5f69) !important;
  color: #fff !important;
  border-radius: 16px !important;
  min-width: 118px;
  box-shadow: 0 18px 34px -18px rgba(15, 118, 110, 0.9);
}

.ghost-action,
.back-link {
  border-radius: 14px !important;
  font-weight: 700;
}

.back-link {
  color: #0f766e !important;
}

.icon-circle-btn {
  min-width: 44px !important;
  width: 44px;
  height: 44px !important;
  padding: 0 !important;
  border-radius: 999px !important;
  background: rgba(15, 118, 110, 0.1) !important;
  color: #0f766e !important;
  box-shadow: none !important;
}

.dialog-card {
  border-radius: 28px !important;
}

.dialog-card__header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 10px;
}

.dialog-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 12px;
  margin-bottom: 10px;
}

.field-spacing {
  margin-bottom: 10px;
}

.section-header-row--wide-gap {
  gap: 20px;
}

@media (max-width: 960px) {
  .legacy-hero-card,
  .section-header-row,
  .question-stack__topline,
  .dialog-card__header {
    flex-direction: column;
    align-items: stretch;
  }

  .legacy-hero-side {
    align-items: stretch;
  }

  .metrics-grid,
  .dialog-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 640px) {
  .legacy-hero-card,
  .glass-panel,
  .legacy-empty-card,
  .dialog-card {
    border-radius: 24px;
    padding: 20px;
  }

  .legacy-hero-title {
    font-size: 1.8rem;
  }
}
</style>