<template>
  <div class="people-page">
    <div v-if="dashboardError" class="people-alert people-alert--error">
      {{ dashboardError }}
    </div>

    <section class="people-toolbar">
      <div class="people-toolbar__filters">
        <div class="people-filter-field">
          <div class="people-filter-field__label">الفرع</div>
          <v-select
            v-model="selectedBranch"
            :items="branchFilterOptions"
            item-text="label"
            item-value="value"
            :menu-props="$dropdownMenuProps"
            dense
            outlined
            hide-details
            class="people-select"
          />
        </div>

        <div class="people-filter-field">
          <div class="people-filter-field__label">الفلتر</div>
          <v-select
            v-model="selectedFilter"
            :items="filterOptions"
            item-text="label"
            item-value="value"
            :menu-props="$dropdownMenuProps"
            dense
            outlined
            hide-details
            class="people-select"
          />
        </div>
      </div>

    </section>

    <section v-if="filteredStudentCards.length === 0" class="people-empty-state">
      لا يوجد طلاب مطابقون للفلاتر الحالية.
    </section>

    <section v-else class="people-cards-list">
      <article
        v-for="student in filteredStudentCards"
        :key="student.id"
        class="people-card"
        :class="{ 'people-card--active': selectedStudentId === student.id }"
        @click="selectStudent(student.id)"
      >
        <div class="people-card__header">
          <button
            type="button"
            class="people-card__badge"
            :class="student.isCertified ? 'people-card__badge--certified' : 'people-card__badge--pending'"
            @click.stop="toggleStudentCertified(student)"
          >
            {{ student.isCertified ? 'تم الاعتماد' : 'اعتماد مجاز' }}
          </button>

          <div class="people-card__identity">
            <h3 class="people-card__name">{{ student.name }}</h3>
            <div class="people-card__meta">المقرئ: {{ student.reciterName }}</div>
            <div class="people-card__meta">رقم الدخول: {{ student.loginId }}</div>
          </div>
        </div>

        <div class="people-card__metrics">
          <div v-for="metric in student.metrics" :key="metric.key" class="people-metric">
            <div class="people-metric__row">
              <div class="people-metric__value">{{ metric.display }}</div>
              <div class="people-metric__label">{{ metric.label }}</div>
            </div>
            <div class="people-metric__track">
              <div class="people-metric__fill" :style="{ width: metric.progressWidth }" />
            </div>
          </div>
        </div>
      </article>
    </section>

    <v-dialog
      :value="dialogOpen"
      max-width="720"
      content-class="people-dialog__content"
      @input="handleDialogToggle"
      @click:outside="closeDialog"
    >
      <div class="people-dialog">
        <div class="people-dialog__header">
          <h2 class="people-dialog__title">{{ dialogTitle }}</h2>
          <button v-if="!isEditing" type="button" class="people-dialog__bulk-button" @click="showBulkHint">
            إضافة جماعية
          </button>
        </div>

        <div class="people-dialog__divider" />

        <div class="people-dialog__form">
          <div class="people-dialog__field">
            <label class="people-dialog__label">اختر النوع</label>
            <v-select
              v-model="dialogEntityType"
              :items="entityOptions"
              item-text="label"
              item-value="value"
              :menu-props="$dropdownMenuProps"
              dense
              outlined
              hide-details
              class="people-dialog__select"
              @change="handleDialogContextChange"
            />
          </div>

          <div class="people-dialog__field">
            <label class="people-dialog__label">اختر الفرع</label>
            <v-select
              v-model="dialogBranchId"
              :items="branchOptions"
              item-text="label"
              item-value="value"
              :menu-props="$dropdownMenuProps"
              dense
              outlined
              hide-details
              class="people-dialog__select"
              @change="handleDialogContextChange"
            />
          </div>

          <div v-if="isEditing" class="people-dialog__field">
            <label class="people-dialog__label">{{ dialogTargetLabel }}</label>
            <v-select
              v-model="editingTargetId"
              :items="editTargetOptions"
              item-text="label"
              item-value="value"
              :menu-props="$dropdownMenuProps"
              dense
              outlined
              hide-details
              class="people-dialog__select"
              @change="handleEditingTargetChange"
            />
          </div>

          <div class="people-dialog__field">
            <label class="people-dialog__label">{{ dialogNameLabel }}</label>
            <v-text-field
              v-model.trim="activeName"
              :placeholder="dialogNamePlaceholder"
              dense
              outlined
              hide-details
              class="people-dialog__input"
            />
          </div>

          <div v-if="dialogEntityType === 'reciter'" class="people-dialog__field">
            <label class="people-dialog__label">الطلاب المرتبطون (اختياري)</label>
            <div class="people-linked-students">
              <button
                v-for="student in linkedStudentOptions"
                :key="student.value"
                type="button"
                class="people-linked-students__item"
                :class="{ 'people-linked-students__item--active': reciterForm.studentIds.includes(student.value) }"
                @click="toggleLinkedStudent(student.value)"
              >
                <span class="people-linked-students__mark" />
                <span class="people-linked-students__name">{{ student.label }}</span>
              </button>
              <div v-if="linkedStudentOptions.length === 0" class="people-linked-students__empty">
                لا يوجد طلاب في هذا الفرع حاليًا.
              </div>
            </div>
          </div>

          <div class="people-dialog__field">
            <label class="people-dialog__label">رقم الدخول</label>
            <v-text-field
              v-model.trim="activeLoginCode"
              placeholder="رقم الدخول"
              dense
              outlined
              hide-details
              class="people-dialog__input"
            />
          </div>
        </div>

        <div class="people-dialog__actions">
          <button type="button" class="people-dialog__submit" @click="submitDialog">
            {{ isEditing ? 'تحديث' : 'إضافة' }}
          </button>
          <button type="button" class="people-dialog__cancel" @click="closeDialog">
            إلغاء
          </button>
        </div>
      </div>
    </v-dialog>
  </div>
</template>

<script>
import { mapActions, mapState } from 'vuex';

const emptyStudentForm = () => ({
  name: '',
  loginId: '',
  branchId: 'male',
  note: '',
});

const emptyReciterForm = () => ({
  name: '',
  loginCode: '',
  branchId: 'male',
  studentIds: [],
});

const clampPercent = (value) => {
  const numeric = Number(value || 0);

  if (!Number.isFinite(numeric)) {
    return 0;
  }

  return Math.max(0, Math.min(100, Math.round(numeric)));
};

const ratioPercent = (value, total) => {
  if (!total) {
    return 0;
  }

  return clampPercent((value / total) * 100);
};

export default {
  name: 'AdminPeopleView',
  props: {
    embedded: {
      type: Boolean,
      default: false,
    },
  },
  data() {
    return {
      selectedStudentId: '',
      selectedBranch: 'all',
      selectedFilter: 'all',
      activeToastId: null,
      activeToastTimer: null,
      dialogOpen: false,
      isEditing: false,
      editingBranchId: '',
      editingTargetId: '',
      dialogEntityType: 'student',
      studentForm: emptyStudentForm(),
      reciterForm: emptyReciterForm(),
      branchOptions: [
        { label: 'معلمين', value: 'male' },
        { label: 'معلمات', value: 'female' },
      ],
      filterOptions: [
        { label: 'الترتيب الأبجدي أ-ي', value: 'all' },
        { label: 'الأعلى إنجازًا', value: 'highest-progress' },
        { label: 'الأقل إنجازًا', value: 'lowest-progress' },
        { label: 'المجازون', value: 'certified' },
      ],
      entityOptions: [
        { label: 'طالب', value: 'student' },
        { label: 'مقرئ', value: 'reciter' },
      ],
    };
  },
  computed: {
    ...mapState(['dashboardSnapshot', 'dashboardError']),
    branchFilterOptions() {
      return [
        { label: 'جميع الفروع', value: 'all' },
        ...this.branchOptions,
      ];
    },
    students() {
      return this.dashboardSnapshot?.students || [];
    },
    reciters() {
      return this.dashboardSnapshot?.reciters || [];
    },
    courses() {
      return this.dashboardSnapshot?.courses || [];
    },
    attendance() {
      return this.dashboardSnapshot?.attendance || [];
    },
    submissions() {
      return this.dashboardSnapshot?.submissions || [];
    },
    selectedStudentRecord() {
      return this.students.find((student) => student.id === this.selectedStudentId) || null;
    },
    editingStudentRecord() {
      return this.students.find((student) => student.id === this.editingTargetId) || null;
    },
    editingReciterRecord() {
      return this.reciters.find((reciter) => reciter.id === this.editingTargetId) || null;
    },
    dialogTitle() {
      if (this.isEditing) {
        return this.dialogEntityType === 'student' ? 'تعديل طالب/ة' : 'تعديل مقرئ/ة';
      }

      return this.dialogEntityType === 'student' ? 'إضافة طالب/ة' : 'إضافة مقرئ/ة';
    },
    dialogTargetLabel() {
      return this.dialogEntityType === 'student' ? 'اختر الطالب/ة' : 'اختر المقرئ/ة';
    },
    dialogNameLabel() {
      return this.dialogEntityType === 'student' ? 'اسم الطالب/ة' : 'اسم المقرئ/ة';
    },
    dialogNamePlaceholder() {
      return this.dialogEntityType === 'student' ? 'اسم الطالب/ة' : 'اسم المقرئ/ة';
    },
    editTargetOptions() {
      if (this.dialogEntityType === 'student') {
        return this.students
          .filter((student) => !this.editingBranchId || student.branchId === this.editingBranchId)
          .map((student) => ({
            label: `${student.name} - ${student.loginId || student.loginCode || 'بدون رقم'}`,
            value: student.id,
          }))
          .sort((left, right) => left.label.localeCompare(right.label, 'ar'));
      }

      return this.reciters
        .filter((reciter) => !this.editingBranchId || reciter.branchId === this.editingBranchId)
        .map((reciter) => ({
          label: `${reciter.name} - ${reciter.loginCode || 'بدون رقم'}`,
          value: reciter.id,
        }))
        .sort((left, right) => left.label.localeCompare(right.label, 'ar'));
    },
    linkedStudentOptions() {
      return this.students
        .filter((student) => student.branchId === this.activeBranchId)
        .map((student) => ({
          label: student.name,
          value: student.id,
        }))
        .sort((left, right) => left.label.localeCompare(right.label, 'ar'));
    },
    nonTaskCoursesCount() {
      return this.courses.filter((course) => course.entityType !== 'task').length || 0;
    },
    taskCoursesCount() {
      return this.courses.filter((course) => course.entityType === 'task').length || 0;
    },
    studentCards() {
      return this.students.map((student) => {
        const studentLoginId = student.loginId || student.loginCode;
        const assignedReciter = this.reciters.find((reciter) => (reciter.studentIds || []).includes(student.id));
        const attendanceCount = this.attendance.filter((record) => record.loginId === studentLoginId).length;
        const preCount = new Set(this.submissions
          .filter((item) => item.loginId === studentLoginId && item.assessmentType === 'pre')
          .map((item) => item.courseId)).size;
        const postCount = new Set(this.submissions
          .filter((item) => item.loginId === studentLoginId && item.assessmentType === 'post')
          .map((item) => item.courseId)).size;
        const tasksCount = new Set(this.submissions
          .filter((item) => item.loginId === studentLoginId && item.assessmentType === 'tasks')
          .map((item) => item.courseId)).size;
        const partsCount = (student.completedParts || []).length;
        const partsProgress = ratioPercent(partsCount, 30);
        const attendanceProgress = ratioPercent(attendanceCount, this.nonTaskCoursesCount || 1);
        const preProgress = ratioPercent(preCount, this.nonTaskCoursesCount || 1);
        const postProgress = ratioPercent(postCount, this.nonTaskCoursesCount || 1);
        const tasksProgress = ratioPercent(tasksCount, this.taskCoursesCount || 1);
        const totalProgress = clampPercent((partsProgress + attendanceProgress + preProgress + postProgress + tasksProgress) / 5);

        return {
          ...student,
          loginId: studentLoginId,
          reciterName: assignedReciter?.name || 'غير مرتبط',
          overallProgress: totalProgress,
          metrics: [
            { key: 'parts', label: 'الأجزاء', display: `${partsProgress}%`, progressWidth: `${partsProgress}%` },
            { key: 'attendance', label: 'الحضور', display: `${attendanceProgress}%`, progressWidth: `${attendanceProgress}%` },
            { key: 'pre', label: 'القبلي', display: `${preProgress}%`, progressWidth: `${preProgress}%` },
            { key: 'post', label: 'البعدي', display: `${postProgress}%`, progressWidth: `${postProgress}%` },
            { key: 'tasks', label: 'المهام الأدائية', display: `${tasksProgress}%`, progressWidth: `${tasksProgress}%` },
            { key: 'overall', label: 'الإجمالي', display: `${totalProgress}%`, progressWidth: `${totalProgress}%` },
          ],
        };
      });
    },
    filteredStudentCards() {
      let cards = this.studentCards.slice();

      if (this.selectedBranch !== 'all') {
        cards = cards.filter((student) => student.branchId === this.selectedBranch);
      }

      if (this.selectedFilter === 'certified') {
        cards = cards.filter((student) => student.isCertified);
      }

      if (this.selectedFilter === 'highest-progress') {
        cards = cards.sort((left, right) => right.overallProgress - left.overallProgress || left.name.localeCompare(right.name, 'ar'));
      } else if (this.selectedFilter === 'lowest-progress') {
        cards = cards.sort((left, right) => left.overallProgress - right.overallProgress || left.name.localeCompare(right.name, 'ar'));
      }

      return cards;
    },
    activeName: {
      get() {
        return this.dialogEntityType === 'student' ? this.studentForm.name : this.reciterForm.name;
      },
      set(value) {
        if (this.dialogEntityType === 'student') {
          this.studentForm.name = value;
        } else {
          this.reciterForm.name = value;
        }
      },
    },
    activeBranchId: {
      get() {
        return this.dialogEntityType === 'student' ? this.studentForm.branchId : this.reciterForm.branchId;
      },
      set(value) {
        if (this.dialogEntityType === 'student') {
          this.studentForm.branchId = value;
        } else {
          this.reciterForm.branchId = value;
        }
      },
    },
    activeLoginCode: {
      get() {
        return this.dialogEntityType === 'student' ? this.studentForm.loginId : this.reciterForm.loginCode;
      },
      set(value) {
        if (this.dialogEntityType === 'student') {
          this.studentForm.loginId = value;
        } else {
          this.reciterForm.loginCode = value;
        }
      },
    },
    dialogBranchId: {
      get() {
        return this.isEditing ? (this.editingBranchId || this.activeBranchId) : this.activeBranchId;
      },
      set(value) {
        if (this.isEditing) {
          this.editingBranchId = value;
        }

        this.activeBranchId = value;
      },
    },
  },
  created() {
    this.loadDashboardSnapshot();
  },
  methods: {
    ...mapActions(['loadDashboardSnapshot', 'addStudent', 'updateStudent', 'saveReciter']),
    showTimedToast(type, message, options = {}) {
      if (this.activeToastTimer) {
        window.clearTimeout(this.activeToastTimer);
        this.activeToastTimer = null;
      }

      if (this.activeToastId !== null && typeof this.$toast.dismiss === 'function') {
        this.$toast.dismiss(this.activeToastId);
        this.activeToastId = null;
      }

      const method = typeof this.$toast?.[type] === 'function' ? this.$toast[type] : this.$toast.success;
      const timeout = typeof options.timeout === 'number' ? options.timeout : 3000;
      const toastId = method(message, {
        ...options,
        timeout,
      });

      this.activeToastId = toastId;
      this.activeToastTimer = window.setTimeout(() => {
        if (this.activeToastId !== null && typeof this.$toast.dismiss === 'function') {
          this.$toast.dismiss(this.activeToastId);
        }

        this.activeToastId = null;
        this.activeToastTimer = null;
      }, timeout);
    },
    async toggleStudentCertified(student) {
      try {
        await this.updateStudent({
          studentId: student.id,
          updates: {
            isCertified: !student.isCertified,
          },
        });

        this.showTimedToast('success', !student.isCertified ? 'تم اعتماد الطالب كمجاز' : 'تمت إزالة الاعتماد');
      } catch (error) {
        this.showTimedToast('error', error?.response?.data?.message || 'تعذر تحديث حالة الاعتماد');
      }
    },
    handleDialogToggle(value) {
      if (value) {
        this.dialogOpen = true;
        return;
      }

      this.closeDialog();
    },
    selectStudent(studentId) {
      this.selectedStudentId = studentId;
    },
    resetForms() {
      this.studentForm = emptyStudentForm();
      this.reciterForm = emptyReciterForm();
      this.editingBranchId = '';
      this.editingTargetId = '';
      this.dialogEntityType = 'student';
      this.isEditing = false;
    },
    populateStudentForm(student) {
      if (!student) {
        this.studentForm = emptyStudentForm();
        return;
      }

      this.studentForm = {
        name: student.name,
        loginId: student.loginId || student.loginCode || '',
        branchId: student.branchId,
        note: student.note || '',
      };
    },
    populateReciterForm(reciter) {
      if (!reciter) {
        this.reciterForm = emptyReciterForm();
        return;
      }

      this.reciterForm = {
        name: reciter.name,
        loginCode: reciter.loginCode || '',
        branchId: reciter.branchId,
        studentIds: [...(reciter.studentIds || [])],
      };
    },
    openCreateDialog() {
      this.resetForms();
      this.studentForm.branchId = this.selectedBranch === 'all' ? 'male' : this.selectedBranch;
      this.reciterForm.branchId = this.selectedBranch === 'all' ? 'male' : this.selectedBranch;
      this.dialogOpen = true;
    },
    openEditDialog() {
      const initialStudent = this.selectedStudentRecord || null;

      this.resetForms();
      this.isEditing = true;
      this.dialogEntityType = 'student';
      this.editingBranchId = initialStudent?.branchId || (this.selectedBranch !== 'all' ? this.selectedBranch : '');
      this.editingTargetId = initialStudent?.id || '';
      this.populateStudentForm(initialStudent);
      this.dialogOpen = true;
    },
    handleDialogContextChange() {
      this.editingTargetId = '';

      if (this.dialogEntityType === 'student') {
        this.populateStudentForm(null);
        this.studentForm.branchId = this.editingBranchId || this.studentForm.branchId;
      } else {
        this.populateReciterForm(null);
        this.reciterForm.branchId = this.editingBranchId || this.reciterForm.branchId;
        this.reciterForm.studentIds = this.reciterForm.studentIds.filter((studentId) => this.linkedStudentOptions.some((student) => student.value === studentId));
      }
    },
    handleEditingTargetChange(targetId) {
      this.editingTargetId = targetId;

      if (this.dialogEntityType === 'student') {
        const student = this.editingStudentRecord;
        this.editingBranchId = student?.branchId || this.editingBranchId;
        this.populateStudentForm(student);
        return;
      }

      const reciter = this.editingReciterRecord;
      this.editingBranchId = reciter?.branchId || this.editingBranchId;
      this.populateReciterForm(reciter);
    },
    toggleLinkedStudent(studentId) {
      if (this.dialogEntityType !== 'reciter') {
        return;
      }

      const selectedIds = new Set(this.reciterForm.studentIds || []);

      if (selectedIds.has(studentId)) {
        selectedIds.delete(studentId);
      } else {
        selectedIds.add(studentId);
      }

      this.reciterForm.studentIds = Array.from(selectedIds);
    },
    closeDialog() {
      this.dialogOpen = false;
      this.resetForms();
    },
    showBulkHint() {
      if (this.$toast.info) {
        this.showTimedToast('info', 'سيتم ربط الإضافة الجماعية لاحقًا.');
        return;
      }

      this.showTimedToast('success', 'سيتم ربط الإضافة الجماعية لاحقًا.');
    },
    async submitDialog() {
      try {
        if (this.dialogEntityType === 'student') {
          if (this.isEditing) {
            if (!this.editingStudentRecord) {
              this.showTimedToast('error', 'اختر الطالب/ة أولًا');
              return;
            }

            await this.updateStudent({
              studentId: this.editingStudentRecord.id,
              updates: {
                name: this.studentForm.name,
                loginCode: this.studentForm.loginId,
                branchId: this.studentForm.branchId,
                note: this.studentForm.note,
              },
            });
            this.selectedStudentId = this.editingStudentRecord.id;
            this.showTimedToast('success', 'تم تحديث الطالب');
          } else {
            await this.addStudent({
              name: this.studentForm.name,
              loginId: this.studentForm.loginId,
              branchId: this.studentForm.branchId,
              note: this.studentForm.note,
            });
            this.showTimedToast('success', 'تمت إضافة الطالب');
          }

          await this.loadDashboardSnapshot();
        } else {
          if (this.isEditing && !this.editingReciterRecord) {
            this.showTimedToast('error', 'اختر المقرئ أولًا');
            return;
          }

          await this.saveReciter({
            currentLoginCode: this.isEditing ? this.editingReciterRecord.loginCode : null,
            name: this.reciterForm.name,
            loginCode: this.reciterForm.loginCode,
            branchId: this.reciterForm.branchId,
            linkedStudentIds: this.reciterForm.studentIds,
          });
          this.showTimedToast('success', this.isEditing ? 'تم تحديث المقرئ' : 'تمت إضافة المقرئ');
          await this.loadDashboardSnapshot();
        }

        this.dialogOpen = false;
        this.resetForms();
      } catch (error) {
        this.showTimedToast('error', error?.response?.data?.message || 'تعذر حفظ البيانات');
      }
    },
  },
  beforeDestroy() {
    if (this.activeToastTimer) {
      window.clearTimeout(this.activeToastTimer);
      this.activeToastTimer = null;
    }

    if (this.activeToastId !== null && typeof this.$toast.dismiss === 'function') {
      this.$toast.dismiss(this.activeToastId);
      this.activeToastId = null;
    }
  },
};
</script>

<style scoped>
.people-page {
  padding: 8px 0 0;
  direction: rtl;
  text-align: right;
}

.people-alert {
  margin-bottom: 18px;
  padding: 14px 18px;
  border-radius: 20px;
  font-size: 0.94rem;
  font-weight: 700;
}

.people-alert--error {
  border: 1px solid rgba(220, 38, 38, 0.16);
  background: rgba(254, 242, 242, 0.95);
  color: #b91c1c;
}

.people-toolbar {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 18px;
  margin-bottom: 22px;
}

.people-toolbar__actions {
  display: flex;
  align-items: center;
  justify-content: flex-start;
  gap: 12px;
  flex-wrap: wrap;
}

.people-toolbar-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  min-height: 48px;
  padding: 0 20px;
  border-radius: 999px;
  border: 1px solid #cfe3ea;
  background: #fff;
  color: #0b5873;
  box-shadow: 0 8px 18px rgba(8, 65, 89, 0.06);
  transition: 0.18s ease;
  font-size: 0.96rem;
  font-weight: 900;
}

.people-toolbar-button--primary {
  border-color: transparent;
  background: linear-gradient(180deg, #1e809b 0%, #146d88 100%);
  color: #fff;
}

.people-toolbar-button--ghost {
  color: #1e6077;
}

.people-toolbar-button:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

.people-toolbar__filters {
  display: flex;
  align-items: flex-end;
  justify-content: flex-start;
  gap: 18px;
  flex-wrap: wrap;
}

.people-filter-field {
  width: min(260px, 100%);
  flex: 1 1 240px;
}

.people-filter-field__label {
  margin-bottom: 8px;
  color: #5f7684;
  font-size: 0.95rem;
  font-weight: 700;
  text-align: right;
}

.people-select :deep(.v-input__slot) {
  min-height: 42px !important;
  border-radius: 16px !important;
  box-shadow: none !important;
  direction: rtl;
}

.people-select :deep(input),
.people-select :deep(.v-select__selection),
.people-select :deep(.v-select__selections) {
  text-align: right;
  justify-content: flex-end;
}

.people-select :deep(.v-input__append-inner) {
  margin-top: 0 !important;
  margin-right: auto !important;
  margin-left: 0 !important;
}

.people-empty-state {
  display: grid;
  place-items: center;
  min-height: 240px;
  border-radius: 28px;
  border: 1px dashed rgba(195, 214, 223, 0.9);
  background: rgba(255, 255, 255, 0.88);
  color: #5f7684;
  font-size: 1rem;
  font-weight: 700;
}

.people-cards-list {
  display: grid;
  gap: 18px;
}

.people-card {
  padding: 18px 18px 20px;
  border-radius: 30px;
  border: 1px solid rgba(219, 231, 236, 0.92);
  background: linear-gradient(180deg, rgba(255, 255, 255, 0.97) 0%, rgba(252, 254, 255, 0.96) 100%);
  box-shadow: 0 14px 32px rgba(12, 64, 82, 0.08);
  cursor: pointer;
  transition: 0.18s ease;
}

.people-card--active {
  border-color: rgba(30, 128, 155, 0.4);
  box-shadow: 0 18px 36px rgba(18, 96, 119, 0.12);
}

.people-card__header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  flex-direction: row-reverse;
  gap: 16px;
  margin-bottom: 18px;
}

.people-card__badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 106px;
  min-height: 40px;
  padding: 0 18px;
  border-radius: 999px;
  border: 1px solid #d4e5ec;
  color: #406070;
  font-size: 0.95rem;
  font-weight: 800;
  background: #fff;
  cursor: pointer;
}

.people-card__badge--certified {
  border-color: rgba(34, 139, 84, 0.28);
  background: rgba(34, 139, 84, 0.12);
  color: #1f7a48;
}

.people-card__badge--pending {
  color: #6a8593;
}

.people-card__identity {
  text-align: right;
}

.people-card__name {
  margin: 0;
  color: #0b4560;
  font-size: 1.04rem;
  font-weight: 900;
}

.people-card__meta {
  margin-top: 4px;
  color: #7b93a1;
  font-size: 0.92rem;
  font-weight: 600;
}

.people-card__metrics {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 12px;
}

.people-metric {
  padding: 14px 16px 16px;
  border-radius: 20px;
  border: 1px solid rgba(220, 231, 237, 0.95);
  background: #fff;
}

.people-metric__row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 10px;
}

.people-metric__value {
  color: #0e4b63;
  font-size: 0.96rem;
  font-weight: 900;
}

.people-metric__label {
  color: #5d7483;
  font-size: 0.96rem;
  font-weight: 800;
}

.people-metric__track {
  height: 12px;
  border-radius: 999px;
  background: #edf3f6;
  overflow: hidden;
}

.people-metric__fill {
  height: 100%;
  min-width: 24px;
  border-radius: inherit;
  background: linear-gradient(90deg, #1c86a0 0%, #1f7f98 100%);
}

.people-dialog {
  padding: 34px 40px 40px;
  border-radius: 36px;
  background: #fff;
  direction: rtl;
  text-align: right;
}

.people-dialog__header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.people-dialog__bulk-button {
  min-height: 42px;
  padding: 0 20px;
  border-radius: 999px;
  border: 1px solid #c9e0e9;
  background: #fff;
  color: #2f6377;
  font-size: 0.96rem;
  font-weight: 900;
}

.people-dialog__title {
  margin: 0;
  color: #0a445e;
  font-size: 1.14rem;
  font-weight: 900;
}

.people-dialog__divider {
  height: 1px;
  margin: 18px 0 26px;
  background: #e1edf2;
}

.people-dialog__form {
  display: grid;
  gap: 18px;
}

.people-dialog__field {
  display: grid;
  gap: 10px;
}

.people-linked-students {
  display: grid;
  gap: 10px;
  max-height: 260px;
  padding: 12px;
  overflow-y: auto;
  border: 1px solid rgba(216, 228, 234, 0.96);
  border-radius: 26px;
  background: linear-gradient(180deg, rgba(248, 252, 253, 0.98) 0%, rgba(255, 255, 255, 0.98) 100%);
}

.people-linked-students__item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 14px;
  min-height: 54px;
  padding: 0 16px;
  border: 1px solid rgba(214, 227, 233, 0.94);
  border-radius: 22px;
  background: #fff;
  color: #173f55;
  font-size: 1rem;
  font-weight: 700;
  text-align: right;
}

.people-linked-students__item--active {
  border-color: rgba(30, 128, 155, 0.32);
  background: rgba(30, 128, 155, 0.08);
  color: #15637d;
}

.people-linked-students__mark {
  width: 24px;
  height: 24px;
  border-radius: 50%;
  border: 2px solid rgba(60, 163, 201, 0.82);
  background: #fff;
  flex: 0 0 24px;
}

.people-linked-students__item--active .people-linked-students__mark {
  border-color: #1e809b;
  background: radial-gradient(circle at center, #1e809b 0 42%, #fff 43% 100%);
}

.people-linked-students__name {
  flex: 1;
}

.people-linked-students__empty {
  padding: 20px 14px;
  color: #6c8592;
  font-size: 0.95rem;
  font-weight: 700;
  text-align: center;
}

.people-dialog__label {
  color: #0d4862;
  font-size: 0.98rem;
  font-weight: 900;
  text-align: right;
}

.people-dialog__select :deep(.v-input__slot),
.people-dialog__input :deep(.v-input__slot) {
  min-height: 50px !important;
  border-radius: 18px !important;
  box-shadow: none !important;
  direction: rtl;
}

.people-dialog__select :deep(input),
.people-dialog__select :deep(.v-select__selection),
.people-dialog__select :deep(.v-select__selections),
.people-dialog__input :deep(input) {
  text-align: right;
}

.people-dialog__select :deep(.v-select__selection),
.people-dialog__select :deep(.v-select__selections) {
  justify-content: flex-end;
}

.people-dialog__select :deep(.v-input__append-inner) {
  margin-top: 0 !important;
  margin-right: auto !important;
  margin-left: 0 !important;
}

.people-dialog__actions {
  display: flex;
  align-items: center;
  gap: 14px;
  margin-top: 18px;
}

.people-dialog__submit,
.people-dialog__cancel {
  min-height: 54px;
  padding: 0 26px;
  border-radius: 999px;
  font-size: 1rem;
  font-weight: 900;
}

.people-dialog__submit {
  border: 0;
  background: linear-gradient(180deg, #1e809b 0%, #146d88 100%);
  color: #fff;
}

.people-dialog__cancel {
  border: 1px solid #c9e0e9;
  background: #fff;
  color: #315f73;
}

@media (max-width: 960px) {
  .people-toolbar {
    flex-direction: column;
    align-items: stretch;
  }

  .people-toolbar__filters {
    width: 100%;
  }

  .people-filter-field {
    width: 100%;
  }

  .people-card__metrics {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 640px) {
  .people-toolbar__filters,
  .people-toolbar__actions,
  .people-card__header {
    flex-direction: column;
    align-items: stretch;
  }

  .people-card__metrics {
    grid-template-columns: minmax(0, 1fr);
  }

  .people-dialog {
    padding: 26px 18px 28px;
    border-radius: 28px;
  }

  .people-dialog__header,
  .people-dialog__actions {
    flex-wrap: wrap;
  }
}
</style>