<template>
  <div class="results-view" :class="{ 'results-view--embedded': embedded }">
    <div v-if="isAttendanceMode" class="prep-layout">
      <section class="prep-card">
        <div class="prep-card__head">
          <div>
            <h1 class="prep-card__title">
              التحضير
            </h1>
            <div v-if="saveStatusText" class="prep-card__status" :class="{ 'prep-card__status--saving': isSavingAttendance }">
              {{ saveStatusText }}
            </div>
          </div>
          <v-btn v-if="!embedded" text color="primary" :to="{ name: 'dashboard' }">
            رجوع للوحة
          </v-btn>
        </div>

        <div class="prep-filters">
          <div class="prep-field">
            <label class="prep-field__label">الفرع</label>
            <v-select
              v-model="attendanceBranchId"
              :items="branchOptions"
              item-text="label"
              item-value="value"
              :menu-props="$dropdownMenuProps"
              dense
              outlined
              hide-details
              class="prep-select"
            />
          </div>

          <div class="prep-field prep-field--wide">
            <label class="prep-field__label">الدورة / المهام</label>
            <v-select
              v-model="attendanceCourseId"
              :items="courseOptions"
              item-text="label"
              item-value="value"
              :menu-props="$dropdownMenuProps"
              dense
              outlined
              hide-details
              class="prep-select"
            />
          </div>

          <button
            type="button"
            class="attendance-toggle"
            :class="{
              'attendance-toggle--active': allVisibleChecked,
              'attendance-toggle--partial': visibleCheckedCount > 0 && !allVisibleChecked,
            }"
            :disabled="!attendanceStudents.length || isSavingAttendance"
            @click="toggleVisibleAttendance"
          >
            <span class="attendance-toggle__dot" />
          </button>
        </div>

        <div class="prep-table-wrap">
          <table class="prep-table">
            <thead>
              <tr>
                <th>الاسم</th>
                <th>رقم الدخول</th>
                <th>حاضر</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="!displayedAttendanceStudents.length">
                <td colspan="3" class="prep-table__empty">
                  لا يوجد طلاب في هذا الفرع.
                </td>
              </tr>
              <tr v-for="student in displayedAttendanceStudents" :key="student.id">
                <td class="prep-table__name">{{ student.name }}</td>
                <td class="prep-table__login">{{ student.loginId || '---' }}</td>
                <td class="prep-table__status">
                  <button
                    type="button"
                    class="attendance-toggle"
                    :class="{ 'attendance-toggle--active': attendanceChecked.includes(student.id) }"
                    :disabled="isSavingAttendance"
                    @click="toggleAttendance(student.id)"
                  >
                    <span class="attendance-toggle__dot" />
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </div>

    <v-container v-else class="py-0 px-0 fill-height">
      <v-row>
        <v-col cols="12">
          <v-card outlined class="pa-6 page-card">
            <div class="d-flex flex-wrap align-center justify-space-between mb-6 page-gap">
              <div>
                <div class="text-overline mb-2">
                  النتائج
                </div>
                <h1 class="text-h5 font-weight-bold mb-2">
                  إدارة النتائج
                </h1>
                <p class="text-body-2 text--secondary mb-0">
                  استيراد النتائج الحالية وعرض سجلاتها مباشرة من النظام.
                </p>
              </div>
              <v-btn v-if="!embedded" text color="primary" :to="{ name: 'dashboard' }">
                رجوع للوحة
              </v-btn>
            </div>

            <v-row>
              <v-col cols="12" md="5">
                <v-card outlined class="pa-4 inner-card">
                  <div class="text-subtitle-1 font-weight-bold mb-3">
                    استيراد نتائج
                  </div>
                  <v-select
                    v-model="resultsCourseId"
                    :items="courseOptions"
                    item-text="label"
                    item-value="value"
                    :menu-props="$dropdownMenuProps"
                    label="الدورة"
                    dense
                    outlined
                  />
                  <v-select
                    v-model="resultsType"
                    :items="assessmentOptions"
                    item-text="label"
                    item-value="value"
                    :menu-props="$dropdownMenuProps"
                    label="نوع النتيجة"
                    dense
                    outlined
                  />
                  <v-textarea
                    v-model="importPayload"
                    label="بيانات JSON"
                    rows="10"
                    outlined
                    hint='مثال: [{"studentName":"أحمد","loginId":"1001","manualScore":8,"answers":[{"questionId":"...","value":"..."}]}]'
                    persistent-hint
                  />
                  <v-btn color="primary" block @click="importResults">
                    استيراد النتائج
                  </v-btn>
                </v-card>
              </v-col>

              <v-col cols="12" md="7">
                <v-card outlined class="pa-4 inner-card">
                  <div class="text-subtitle-1 font-weight-bold mb-3">
                    النتائج الحالية
                  </div>
                  <div v-if="selectedSubmissions.length === 0" class="text-body-2 text--secondary">
                    لا توجد نتائج لهذا الاختيار.
                  </div>
                  <div v-else class="list-grid">
                    <div v-for="submission in selectedSubmissions" :key="submission.id" class="list-item">
                      <div class="font-weight-bold mb-1">
                        {{ submission.studentName }}
                      </div>
                      <div class="text-caption text--secondary mb-2">
                        {{ submission.loginId }} | {{ submission.submittedAt }}
                      </div>
                      <div class="text-body-2">
                        الدرجة اليدوية: {{ submission.manualScore === null || submission.manualScore === undefined ? 'غير محددة' : submission.manualScore }}
                      </div>
                    </div>
                  </div>
                </v-card>
              </v-col>
            </v-row>
          </v-card>
        </v-col>
      </v-row>
    </v-container>
  </div>
</template>

<script>
import { mapActions, mapState } from 'vuex';

export default {
  name: 'AdminResultsView',
  props: {
    embedded: {
      type: Boolean,
      default: false,
    },
    panelMode: {
      type: String,
      default: '',
    },
  },
  data() {
    return {
      attendanceCourseId: '',
      attendanceBranchId: 'male',
      attendanceChecked: [],
      attendanceSaveTimer: null,
      isSavingAttendance: false,
      saveStatusText: '',
      resultsCourseId: '',
      resultsType: 'pre',
      importPayload: '',
      branchOptions: [
        { label: 'معلمين', value: 'male' },
        { label: 'معلمات', value: 'female' },
      ],
      assessmentOptions: [
        { label: 'قبلي', value: 'pre' },
        { label: 'بعدي', value: 'post' },
        { label: 'مهام', value: 'tasks' },
      ],
    };
  },
  computed: {
    ...mapState(['dashboardSnapshot']),
    courses() {
      return this.dashboardSnapshot?.courses || [];
    },
    students() {
      return this.dashboardSnapshot?.students || [];
    },
    attendance() {
      return this.dashboardSnapshot?.attendance || [];
    },
    submissions() {
      return this.dashboardSnapshot?.submissions || [];
    },
    courseOptions() {
      return this.courses.map((course) => ({ label: course.title, value: course.id }));
    },
    isAttendanceMode() {
      return this.panelMode === 'attendance';
    },
    attendanceStudents() {
      return this.students.filter((student) => student.branchId === this.attendanceBranchId);
    },
    displayedAttendanceStudents() {
      return [...this.attendanceStudents]
        .sort((left, right) => {
          const leftChecked = this.attendanceChecked.includes(left.id) ? 1 : 0;
          const rightChecked = this.attendanceChecked.includes(right.id) ? 1 : 0;

          if (leftChecked !== rightChecked) {
            return rightChecked - leftChecked;
          }

          return (left.name || '').localeCompare(right.name || '', 'ar');
        });
    },
    visibleCheckedCount() {
      return this.attendanceStudents.filter((student) => this.attendanceChecked.includes(student.id)).length;
    },
    allVisibleChecked() {
      return this.attendanceStudents.length > 0 && this.visibleCheckedCount === this.attendanceStudents.length;
    },
    selectedAttendanceRecords() {
      return this.attendance.filter((record) => record.courseId === this.attendanceCourseId);
    },
    selectedSubmissions() {
      return this.submissions.filter((submission) => submission.courseId === this.resultsCourseId && submission.assessmentType === this.resultsType);
    },
  },
  watch: {
    courseOptions: {
      immediate: true,
      handler(options) {
        if (!this.attendanceCourseId && options.length) {
          this.attendanceCourseId = options[0].value;
        }

        if (!this.resultsCourseId && options.length) {
          this.resultsCourseId = options[0].value;
        }
      },
    },
    selectedAttendanceRecords: {
      immediate: true,
      handler(records) {
        this.attendanceChecked = records.map((record) => {
          const student = this.students.find((item) => item.loginId === record.loginId);

          return student?.id || null;
        }).filter(Boolean);
      },
    },
  },
  created() {
    this.loadDashboardSnapshot();
  },
  beforeDestroy() {
    if (this.attendanceSaveTimer) {
      clearTimeout(this.attendanceSaveTimer);
    }
  },
  methods: {
    ...mapActions(['loadDashboardSnapshot', 'setManualAttendance', 'bulkImportAssessments']),
    toggleAttendance(studentId) {
      this.attendanceChecked = this.attendanceChecked.includes(studentId)
        ? this.attendanceChecked.filter((id) => id !== studentId)
        : [...this.attendanceChecked, studentId];

      this.queueAttendanceSave();
    },
    toggleVisibleAttendance() {
      const visibleStudentIds = this.attendanceStudents.map((student) => student.id);

      if (this.allVisibleChecked) {
        this.attendanceChecked = this.attendanceChecked.filter((id) => !visibleStudentIds.includes(id));
      } else {
        const checkedIds = new Set(this.attendanceChecked);

        visibleStudentIds.forEach((studentId) => checkedIds.add(studentId));
        this.attendanceChecked = Array.from(checkedIds);
      }

      this.queueAttendanceSave();
    },
    queueAttendanceSave() {
      if (!this.attendanceCourseId) {
        return;
      }

      this.saveStatusText = 'سيتم الحفظ تلقائيًا...';

      if (this.attendanceSaveTimer) {
        clearTimeout(this.attendanceSaveTimer);
      }

      this.attendanceSaveTimer = setTimeout(() => {
        this.attendanceSaveTimer = null;
        this.saveAttendance();
      }, 250);
    },
    async saveAttendance() {
      try {
        this.isSavingAttendance = true;
        this.saveStatusText = 'جارٍ حفظ التحضير...';
        const presentStudents = this.students.filter((student) => this.attendanceChecked.includes(student.id));
        await this.setManualAttendance({
          courseId: this.attendanceCourseId,
          presentStudents: presentStudents.map((student) => ({
            loginId: student.loginId,
            studentName: student.name,
            studentId: student.id,
          })),
        });
        this.saveStatusText = 'تم حفظ التحضير';
      } catch (error) {
        this.saveStatusText = 'تعذر حفظ التحضير';
        this.$toast.error(error?.response?.data?.message || 'تعذر حفظ الحضور');
      } finally {
        this.isSavingAttendance = false;
      }
    },
    async importResults() {
      try {
        const submissions = JSON.parse(this.importPayload);
        await this.bulkImportAssessments({
          courseId: this.resultsCourseId,
          assessmentType: this.resultsType,
          submissions,
        });
        this.importPayload = '';
        this.$toast.success('تم استيراد النتائج');
      } catch (error) {
        this.$toast.error(error?.response?.data?.message || error?.message || 'تعذر استيراد النتائج');
      }
    },
  },
};
</script>

<style scoped>
.results-view {
  width: 100%;
}

.results-view--embedded {
  padding: 0;
}

.prep-layout {
  width: 100%;
}

.prep-card {
  background: #fff;
  border: 1px solid #e6edf3;
  border-radius: 30px;
  padding: 28px 28px 18px;
  box-shadow: 0 12px 34px rgba(15, 23, 42, 0.04);
}

.prep-card__head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
  margin-bottom: 18px;
}

.prep-card__title {
  margin: 0;
  color: #0f3554;
  font-size: 2rem;
  font-weight: 800;
  line-height: 1.2;
}

.prep-card__status {
  margin-top: 8px;
  color: #6c8193;
  font-size: 0.95rem;
}

.prep-card__status--saving {
  color: #1787a6;
}

.prep-filters {
  display: grid;
  grid-template-columns: minmax(220px, 0.95fr) minmax(260px, 1.15fr) 54px;
  align-items: end;
  gap: 16px;
  padding-bottom: 14px;
  border-bottom: 1px solid #e8eef4;
}

.prep-field {
  min-width: 0;
}

.prep-field--wide {
  min-width: 0;
}

.prep-field__label {
  display: block;
  margin: 0 0 10px;
  color: #0f3554;
  font-size: 1rem;
  font-weight: 700;
}

.prep-select ::v-deep .v-input__slot {
  min-height: 44px !important;
  border-radius: 18px !important;
  border-color: #d6e4ef !important;
  box-shadow: none !important;
}

.prep-select ::v-deep .v-select__selection,
.prep-select ::v-deep .v-select__selections,
.prep-select ::v-deep .v-label {
  color: #35556f !important;
}

.prep-table-wrap {
  overflow: hidden;
}

.prep-table {
  width: 100%;
  border-collapse: collapse;
}

.prep-table thead th {
  padding: 18px 12px 14px;
  color: #5f7790;
  font-size: 1rem;
  font-weight: 700;
  text-align: right;
  border-bottom: 1px solid #dfe8f0;
}

.prep-table tbody td {
  padding: 18px 12px;
  color: #244764;
  font-size: 1rem;
  border-bottom: 1px solid #e7eef4;
}

.prep-table tbody tr:last-child td {
  border-bottom: none;
}

.prep-table__name {
  font-weight: 700;
}

.prep-table__login {
  width: 160px;
  color: #577089;
  white-space: nowrap;
}

.prep-table__status {
  width: 88px;
  text-align: left;
}

.prep-table__empty {
  padding: 34px 12px !important;
  color: #6c8193 !important;
  text-align: center !important;
}

.attendance-toggle {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 28px;
  height: 28px;
  padding: 0;
  border: 2px solid #6aaecd;
  border-radius: 50%;
  background: transparent;
  transition: background-color 0.2s ease, border-color 0.2s ease, opacity 0.2s ease;
}

.attendance-toggle:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.attendance-toggle__dot {
  width: 14px;
  height: 14px;
  border-radius: 50%;
  background: transparent;
  transition: background-color 0.2s ease;
}

.attendance-toggle--active {
  border-color: #1484a7;
}

.attendance-toggle--active .attendance-toggle__dot,
.attendance-toggle--partial .attendance-toggle__dot {
  background: #1484a7;
}

.page-card {
  border-radius: 24px;
}

.inner-card {
  border-radius: 20px;
}

.list-grid,
.attendance-list {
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

@media (max-width: 960px) {
  .prep-card {
    padding: 22px 18px 12px;
    border-radius: 24px;
  }

  .prep-card__title {
    font-size: 1.65rem;
  }

  .prep-filters {
    grid-template-columns: 1fr;
  }

  .prep-filters > :last-child {
    justify-self: start;
  }
}

@media (max-width: 600px) {
  .prep-card__head {
    flex-direction: column;
  }

  .prep-table,
  .prep-table thead,
  .prep-table tbody,
  .prep-table tr,
  .prep-table th,
  .prep-table td {
    display: block;
    width: 100%;
  }

  .prep-table thead {
    display: none;
  }

  .prep-table tbody tr {
    padding: 14px 0;
    border-bottom: 1px solid #e7eef4;
  }

  .prep-table tbody tr:last-child {
    border-bottom: none;
  }

  .prep-table tbody td {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 8px 0;
    border-bottom: none;
  }

  .prep-table tbody td::before {
    color: #5f7790;
    font-weight: 700;
  }

  .prep-table__name::before {
    content: 'الاسم';
  }

  .prep-table__login::before {
    content: 'رقم الدخول';
  }

  .prep-table__status::before {
    content: 'حاضر';
  }
}
</style>