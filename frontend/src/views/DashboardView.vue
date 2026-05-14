<template>
  <div class="dashboard-page">
    <aside class="dashboard-sidebar" :class="{ 'dashboard-sidebar--open': mobileMenuOpen }">
      <router-link :to="{ name: 'home' }" class="dashboard-sidebar__brand">
        <img src="/اللوقو-شفاف.png" alt="شعار البرنامج" class="dashboard-sidebar__logo">
        <div class="dashboard-sidebar__title">لوحة التحكم</div>
      </router-link>

      <nav class="dashboard-nav">
        <template v-for="item in dashboardMenu">
          <div v-if="item.dividerBefore" :key="`${item.id}-divider`" class="dashboard-nav__divider" />
        <button
          :key="item.id"
          type="button"
          class="dashboard-nav__item"
          :class="{ 'dashboard-nav__item--active': activeMenu === item.id }"
          :disabled="panelLoading"
          @click="handleMenu(item)"
        >
          <span class="dashboard-nav__copy">
            <span class="dashboard-nav__icon"><v-icon small>{{ item.icon }}</v-icon></span>
            <span class="dashboard-nav__label">{{ item.label }}</span>
          </span>
          <span class="dashboard-nav__dot" />
        </button>
        </template>
      </nav>
    </aside>

    <div v-if="mobileMenuOpen" class="dashboard-backdrop" @click="mobileMenuOpen = false" />

    <main class="dashboard-main">
      <header class="dashboard-topbar">
        <div class="dashboard-topbar__mobile">
          <button type="button" class="dashboard-icon-button" @click="mobileMenuOpen = !mobileMenuOpen" aria-label="فتح القائمة">
            <v-icon>{{ mobileMenuOpen ? 'mdi-close' : 'mdi-menu' }}</v-icon>
          </button>
        </div>
        <div class="dashboard-topbar__welcome">
          <div class="dashboard-topbar__label">مرحبًا</div>
          <div class="dashboard-topbar__name">{{ adminName }}</div>
        </div>
        <div v-if="activeMenu === 'users'" class="dashboard-topbar__actions">
          <button
            type="button"
            class="dashboard-topbar__action dashboard-topbar__action--ghost"
            @click="openUsersEditDialog"
          >
            تعديل
          </button>
          <button
            type="button"
            class="dashboard-topbar__action"
            @click="openUsersCreateDialog"
          >
            إضافة
          </button>
        </div>
      </header>

      <div v-if="dashboardError" class="dashboard-error">
        تعذر الاتصال بقاعدة البيانات: {{ dashboardError }}
      </div>

      <section v-if="showDashboardLoader" class="dashboard-loader-shell">
        <div class="dashboard-loader-shell__inner">
          <div class="loader" aria-hidden="true" />
        </div>
      </section>

      <template v-else-if="activeMenu === 'overview'">
      <section id="overview" class="dashboard-section dashboard-section--hero">
        <div class="dashboard-card dashboard-card--overview-header">
          <div class="dashboard-overview-header__top">
            <div class="dashboard-card__title-wrap">
              <h1 class="dashboard-card__title dashboard-card__title--overview">المؤشرات الإجمالية</h1>
            </div>
            <div class="dashboard-overview-filter">
              <v-select
                v-model="selectedOverviewBranch"
                :items="overviewBranchOptions"
                item-text="label"
                item-value="value"
                :menu-props="$dropdownMenuProps"
                dense
                outlined
                hide-details
                class="dashboard-overview-filter__select"
              />
            </div>
          </div>
          <div id="quick-links" class="dashboard-overview-actions dashboard-overview-actions--inside">
            <button
              v-for="action in overviewTopActions"
              :key="action.id"
              type="button"
              class="dashboard-overview-action"
              :disabled="panelLoading || overviewDialogLoading"
              @click="handleOverviewAction(action)"
            >
              <v-icon small>{{ action.icon }}</v-icon>
              <span>{{ action.label }}</span>
            </button>
          </div>
        </div>

        <div class="dashboard-card dashboard-card--indicators">
          <div class="dashboard-indicators-grid">
            <article v-for="indicator in dashboardIndicators" :key="indicator.key" class="dashboard-indicator-card">
              <div class="dashboard-indicator-ring" :style="indicatorStyle(indicator.progress)">
                <div class="dashboard-indicator-ring__inner">{{ indicator.display }}</div>
              </div>
              <div class="dashboard-indicator-card__label">{{ indicator.label }}</div>
            </article>
          </div>
        </div>
      </section>

      <section class="dashboard-grid">
        <div class="dashboard-grid__main">
          <article id="notifications" class="dashboard-card">
            <div class="dashboard-section__heading">
              <div><h2>الإشعارات</h2></div>
            </div>
            <div v-if="recentNotifications.length === 0" class="dashboard-empty-state">
              لا توجد إشعارات حتى الآن.
            </div>
            <div v-else class="dashboard-stack-list">
              <article v-for="notification in recentNotifications" :key="notification.id" class="dashboard-stack-item">
                <div class="dashboard-stack-item__title">{{ notification.title }}</div>
                <div class="dashboard-stack-item__text">{{ notification.message }}</div>
                <div class="dashboard-stack-item__meta">{{ notification.createdAt }}</div>
              </article>
            </div>
          </article>

          <article id="activity-log" class="dashboard-card">
            <div class="dashboard-section__heading">
              <div><h2>سجل النشاط</h2></div>
            </div>
            <div v-if="recentActivityLogs.length === 0" class="dashboard-empty-state">
              لا توجد عمليات مسجلة حتى الآن.
            </div>
            <div v-else class="dashboard-stack-list">
              <article v-for="log in recentActivityLogs" :key="log.id" class="dashboard-stack-item">
                <div class="dashboard-stack-item__row">
                  <div class="dashboard-stack-item__title">{{ log.action }}</div>
                  <span class="dashboard-status-badge" :class="log.status === 'نجحت' ? 'dashboard-status-badge--success' : 'dashboard-status-badge--warning'">
                    {{ log.status }}
                  </span>
                </div>
                <div class="dashboard-stack-item__text">{{ log.target }}</div>
                <div class="dashboard-stack-item__meta">{{ log.actorName || 'بدون اسم' }}</div>
              </article>
            </div>
          </article>

          <article id="permissions" class="dashboard-card">
            <div class="dashboard-section__heading">
              <div><h2>الصلاحيات</h2></div>
            </div>
            <div v-if="permissionGroups.length === 0" class="dashboard-empty-state">
              لا توجد صلاحيات محفوظة حتى الآن.
            </div>
            <div v-else class="dashboard-permissions-grid">
              <article v-for="group in permissionGroups" :key="group.role" class="dashboard-permission-card">
                <div class="dashboard-permission-card__title">{{ group.label }}</div>
                <div class="dashboard-chip-wrap">
                  <span v-for="permission in group.permissions" :key="permission" class="dashboard-chip">{{ permission }}</span>
                </div>
              </article>
            </div>
          </article>
        </div>

        <aside class="dashboard-grid__side">
          <article id="uploads" class="dashboard-card dashboard-card--sticky">
            <div class="dashboard-section__heading">
              <div><h2>النسخة الاحتياطية</h2></div>
            </div>
            <upload-card />
          </article>
        </aside>
      </section>
      </template>

      <section v-else class="dashboard-workspace-panel">
        <component :is="currentWorkspaceComponent" ref="workspacePanel" v-bind="currentWorkspaceProps" />
      </section>

      <v-dialog v-model="linksDialogOpen" max-width="760" @click:outside="linksDialogOpen = false">
        <v-card class="dashboard-dialog-card pa-5">
          <div class="dashboard-dialog-card__header">
            <div>
              <div class="dashboard-dialog-card__eyebrow">الروابط</div>
              <h2 class="dashboard-dialog-card__title">روابط الدورات</h2>
            </div>
            <v-btn icon @click="linksDialogOpen = false"><v-icon>mdi-close</v-icon></v-btn>
          </div>

          <v-select
            v-model="selectedLinksCourseId"
            :items="courseDialogOptions"
            item-text="label"
            item-value="value"
            :menu-props="$dropdownMenuProps"
            label="الدورة"
            dense
            outlined
            class="dashboard-dialog-card__field"
          />
          <v-text-field
            v-model.trim="linksDraft.youtubeUrl"
            label="رابط يوتيوب"
            dense
            outlined
            class="dashboard-dialog-card__field"
          />

          <div class="dashboard-dialog-card__actions">
            <v-btn text @click="linksDialogOpen = false">إلغاء</v-btn>
            <v-btn color="primary" depressed :loading="linksSubmitting" :disabled="!selectedLinksCourseId" @click="saveCourseLink">حفظ</v-btn>
          </div>
        </v-card>
      </v-dialog>

      <v-dialog v-model="adminsDialogOpen" max-width="760" @click:outside="resetAdminDialog">
        <v-card class="dashboard-dialog-card dashboard-supervision-manager pa-0">
          <div class="dashboard-dialog-card__header dashboard-dialog-card__header--panel dashboard-supervision-manager__header px-5 py-4">
            <div>
              <h2 class="dashboard-dialog-card__title">الإشراف</h2>
            </div>
            <v-btn icon @click="resetAdminDialog"><v-icon>mdi-close</v-icon></v-btn>
          </div>

          <div class="dashboard-supervision-manager__body px-5 pt-5 pb-4">
            <div class="dashboard-admins-list dashboard-supervision-manager__list-shell">
              <div v-if="adminsLoading" class="dashboard-empty-state">جارٍ تحميل المشرفين...</div>
              <div v-else-if="dashboardAccounts.length === 0" class="dashboard-empty-state">لا توجد حسابات إشرافية حالياً.</div>
              <div v-else class="dashboard-admins-stack dashboard-admins-stack--supervision">
                <div v-for="account in dashboardAccounts" :key="account.id" class="dashboard-admin-card dashboard-admin-card--supervision">
                  <button
                    type="button"
                    class="dashboard-course-row__icon dashboard-course-row__icon--delete"
                    :disabled="adminDeletingId === account.id || currentUser?.id === account.id"
                    @click="removeDashboardAccount(account.id)"
                  >
                    <v-icon small>mdi-delete-outline</v-icon>
                  </button>

                  <div class="dashboard-admin-card__content dashboard-admin-card__content--supervision">
                    <div class="dashboard-admin-card__name">{{ account.name }}</div>
                    <div class="dashboard-admin-card__meta">{{ roleLabel(account.role) }} - {{ account.loginCode }}</div>
                  </div>
                </div>
              </div>
            </div>

            <div class="dashboard-supervision-form">
              <div class="dashboard-supervision-field">
                <label class="dashboard-supervision-field__label">المسمى</label>
                <v-select
                  v-model="adminForm.role"
                  :items="adminRoleOptions"
                  item-text="label"
                  item-value="value"
                  :menu-props="$dropdownMenuProps"
                  dense
                  outlined
                  hide-details
                  class="dashboard-supervision-field__input"
                />
              </div>

              <div class="dashboard-supervision-field">
                <label class="dashboard-supervision-field__label">الاسم</label>
                <v-text-field
                  v-model.trim="adminForm.name"
                  placeholder="الاسم"
                  dense
                  outlined
                  hide-details
                  class="dashboard-supervision-field__input"
                />
              </div>

              <div class="dashboard-supervision-field">
                <label class="dashboard-supervision-field__label">رقم الدخول</label>
                <v-text-field
                  v-model.trim="adminForm.loginCode"
                  placeholder="رقم الدخول"
                  dense
                  outlined
                  hide-details
                  class="dashboard-supervision-field__input"
                />
              </div>
            </div>

            <div v-if="adminError" class="dashboard-dialog-error">{{ adminError }}</div>
          </div>

          <div class="dashboard-supervision-manager__footer px-5 py-4">
            <v-btn color="primary" depressed class="dashboard-supervision-manager__submit" :loading="adminSubmitting" @click="submitDashboardAccount">إضافة</v-btn>
            <v-btn outlined class="dashboard-course-manager__cancel" @click="resetAdminDialog">إلغاء</v-btn>
          </div>
        </v-card>
      </v-dialog>

      <v-dialog v-model="coursesDialogOpen" max-width="980" @click:outside="resetCourseManager">
        <v-card class="dashboard-dialog-card dashboard-course-manager pa-0">
          <div class="dashboard-dialog-card__header dashboard-dialog-card__header--panel dashboard-course-manager__header px-5 py-4">
            <div>
              <h2 class="dashboard-dialog-card__title">إدارة الدورات</h2>
            </div>
            <v-btn icon @click="resetCourseManager"><v-icon>mdi-close</v-icon></v-btn>
          </div>

          <div class="dashboard-course-manager__body px-5 pt-5 pb-4">
            <div class="dashboard-course-manager__toolbar">
              <v-btn
                color="primary"
                depressed
                class="dashboard-course-manager__submit"
                :loading="courseManagerSubmitting"
                @click="submitCourseManager"
              >
                {{ courseManagerEditingId ? 'حفظ' : 'إضافة' }}
                <v-icon small class="mr-2">mdi-plus</v-icon>
              </v-btn>

              <v-text-field
                v-model.trim="courseManagerTitle"
                :placeholder="courseManagerEditingId ? 'تعديل اسم الدورة' : 'اسم الدورة'"
                dense
                outlined
                hide-details
                class="dashboard-course-manager__input"
              />
            </div>

            <div class="dashboard-course-manager__list-shell">
              <div v-if="manageableCourses.length === 0" class="dashboard-empty-state">
                لا توجد دورات حالياً.
              </div>

              <div v-else class="dashboard-course-manager__list">
                <div
                  v-for="course in manageableCourses"
                  :key="course.id"
                  class="dashboard-course-row"
                  :class="{ 'dashboard-course-row--editing': courseManagerEditingId === course.id }"
                >
                  <div class="dashboard-course-row__actions">
                    <button
                      type="button"
                      class="dashboard-course-row__icon dashboard-course-row__icon--delete"
                      :disabled="courseManagerDeletingId === course.id || courseManagerSubmitting"
                      @click="removeManagedCourse(course.id)"
                    >
                      <v-icon small>mdi-delete-outline</v-icon>
                    </button>
                    <button
                      type="button"
                      class="dashboard-course-row__icon"
                      :disabled="courseManagerSubmitting"
                      @click="startCourseEdit(course)"
                    >
                      <v-icon small>mdi-pencil-outline</v-icon>
                    </button>
                  </div>

                  <div class="dashboard-course-row__title">{{ course.title }}</div>
                </div>
              </div>
            </div>
          </div>

          <div class="dashboard-course-manager__footer px-5 py-4">
            <v-btn outlined class="dashboard-course-manager__cancel" @click="resetCourseManager">
              إلغاء
            </v-btn>
          </div>
        </v-card>
      </v-dialog>

      <v-dialog v-model="templatesDialogOpen" max-width="860" @click:outside="templatesDialogOpen = false">
        <v-card class="dashboard-dialog-card pa-5">
          <div class="dashboard-dialog-card__header">
            <div>
              <div class="dashboard-dialog-card__eyebrow">قوالب الإشعارات</div>
              <h2 class="dashboard-dialog-card__title">قوالب إشعارات الدورات</h2>
            </div>
            <v-btn icon @click="templatesDialogOpen = false"><v-icon>mdi-close</v-icon></v-btn>
          </div>

          <v-select
            v-model="selectedTemplateCourseId"
            :items="courseDialogOptions"
            item-text="label"
            item-value="value"
            :menu-props="$dropdownMenuProps"
            label="الدورة"
            dense
            outlined
            class="dashboard-dialog-card__field"
          />

          <div class="dashboard-template-grid">
            <v-textarea v-model="templateDraft.pre" label="قالب القبلي" rows="3" outlined hide-details />
            <v-textarea v-model="templateDraft.post" label="قالب البعدي" rows="3" outlined hide-details />
            <v-textarea v-model="templateDraft.tasks" label="قالب المهام" rows="3" outlined hide-details />
          </div>

          <div class="dashboard-dialog-card__actions">
            <v-btn text @click="templatesDialogOpen = false">إلغاء</v-btn>
            <v-btn color="primary" depressed :loading="templatesSubmitting" :disabled="!selectedTemplateCourseId" @click="saveNotificationTemplates">حفظ</v-btn>
          </div>
        </v-card>
      </v-dialog>
    </main>
  </div>
</template>

<script>
import { mapActions, mapState } from 'vuex';
import UploadCard from '../components/UploadCard.vue';
import AdminAssessmentView from './AdminAssessmentView.vue';
import AdminFinalExamView from './AdminFinalExamView.vue';
import AdminPeopleView from './AdminPeopleView.vue';
import AdminCommunicationsView from './AdminCommunicationsView.vue';
import AdminResultsView from './AdminResultsView.vue';

const completionRate = (items, total) => {
  if (!total) {
    return 0;
  }

  return (items / total) * 100;
};

export default {
  name: 'DashboardView',
  components: {
    UploadCard,
    AdminAssessmentView,
    AdminFinalExamView,
    AdminPeopleView,
    AdminCommunicationsView,
    AdminResultsView,
  },
  data() {
    return {
      mobileMenuOpen: false,
      activeMenu: 'overview',
      panelLoading: false,
      selectedOverviewBranch: 'all',
      linksDialogOpen: false,
      adminsDialogOpen: false,
      coursesDialogOpen: false,
      templatesDialogOpen: false,
      linksSubmitting: false,
      templatesSubmitting: false,
      adminsLoading: false,
      adminSubmitting: false,
      adminDeletingId: '',
      adminError: '',
      selectedLinksCourseId: '',
      selectedTemplateCourseId: '',
      linksDraft: {
        youtubeUrl: '',
      },
      templateDraft: {
        pre: '',
        post: '',
        tasks: '',
      },
      dashboardAccounts: [],
      adminForm: {
        role: 'male_manager',
        name: '',
        loginCode: '',
      },
      courseManagerTitle: '',
      courseManagerEditingId: '',
      courseManagerSubmitting: false,
      courseManagerDeletingId: '',
    };
  },
  computed: {
    ...mapState(['dashboardSnapshot', 'dashboardLoading', 'dashboardError', 'currentUser']),
    showDashboardLoader() {
      return this.panelLoading || (this.dashboardLoading && !this.dashboardSnapshot);
    },
    overviewDialogLoading() {
      return this.linksSubmitting || this.templatesSubmitting || this.adminsLoading || this.adminSubmitting;
    },
    adminName() {
      const permissions = this.permissionGroups;

      if (permissions.length > 0) {
        return permissions[0].label;
      }

      return 'مدير النظام';
    },
    dashboardMenu() {
      return [
        { id: 'overview', label: 'الرئيسية', icon: 'mdi-home-outline', mode: 'panel' },
        { id: 'attendance', label: 'التحضير', icon: 'mdi-account-check-outline', mode: 'panel' },
        { id: 'courses', label: 'الاختبارات', icon: 'mdi-database-outline', mode: 'panel' },
        { id: 'tasks', label: 'المهام الأدائية', icon: 'mdi-clipboard-text-outline', mode: 'panel' },
        { id: 'finalexam', label: 'الاختبار النهائي', icon: 'mdi-school-outline', mode: 'panel' },
        { id: 'users', label: 'المستخدمين', icon: 'mdi-account-group-outline', mode: 'panel' },
        { id: 'satisfaction', label: 'استبيان الرضا', icon: 'mdi-clipboard-text-clock-outline', mode: 'section', target: 'quick-links' },
        { id: 'results', label: 'النتائج', icon: 'mdi-chart-box-outline', mode: 'panel' },
        { id: 'permissions', label: 'الصلاحيات', icon: 'mdi-shield-check-outline', mode: 'section', target: 'permissions', dividerBefore: true },
        { id: 'notifications', label: 'الإشعارات', icon: 'mdi-bell-outline', mode: 'panel' },
        { id: 'activitylog', label: 'سجل النشاط', icon: 'mdi-clipboard-text-outline', mode: 'panel' },
        { id: 'backup', label: 'النسخة الاحتياطية', icon: 'mdi-database-outline', mode: 'section', target: 'uploads' },
      ];
    },
    adminLinks() {
      return [
        {
          name: 'pre',
          title: 'إدارة القبلي',
          icon: 'mdi-clipboard-text-clock-outline',
          panel: 'courses',
        },
        {
          name: 'post',
          title: 'إدارة البعدي',
          icon: 'mdi-clipboard-check-outline',
          panel: 'post',
        },
        {
          name: 'tasks',
          title: 'إدارة المهام',
          icon: 'mdi-clipboard-list-outline',
          panel: 'tasks',
        },
        {
          name: 'final',
          title: 'إدارة النهائي',
          icon: 'mdi-trophy-outline',
          panel: 'finalexam',
        },
        {
          name: 'people',
          title: 'الطلاب والمقرئون',
          icon: 'mdi-account-group-outline',
          panel: 'users',
        },
        {
          name: 'communications',
          title: 'الإشعارات والنشاط',
          icon: 'mdi-bell-outline',
          panel: 'notifications',
        },
        {
          name: 'results',
          title: 'النتائج والحضور',
          icon: 'mdi-chart-box-outline',
          panel: 'results',
        },
      ];
    },
    overviewTopActions() {
      return [
        { id: 'links', label: 'الروابط', icon: 'mdi-link-variant', type: 'dialog' },
        { id: 'supervision', label: 'الإشراف', icon: 'mdi-shield-check-outline', type: 'dialog' },
        { id: 'courses-shortcut', label: 'الدورات', icon: 'mdi-book-open-page-variant-outline', type: 'dialog' },
        { id: 'templates', label: 'قوالب الإشعارات', icon: 'mdi-file-document-edit-outline', type: 'dialog' },
      ];
    },
    courseDialogOptions() {
      return (this.dashboardSnapshot?.courses || []).map((course) => ({
        label: course.title,
        value: course.id,
      }));
    },
    selectedLinksCourse() {
      return (this.dashboardSnapshot?.courses || []).find((course) => course.id === this.selectedLinksCourseId) || null;
    },
    selectedTemplateCourse() {
      return (this.dashboardSnapshot?.courses || []).find((course) => course.id === this.selectedTemplateCourseId) || null;
    },
    manageableCourses() {
      return [...((this.dashboardSnapshot?.courses || []).filter((course) => course.entityType !== 'task'))]
        .sort((left, right) => (left.title || '').localeCompare(right.title || '', 'ar'));
    },
    adminRoleOptions() {
      return [
        { label: 'مدير عام', value: 'admin' },
        { label: 'مشرف', value: 'male_manager' },
        { label: 'مشرفة', value: 'female_manager' },
      ];
    },
    overviewBranchOptions() {
      return [
        { label: 'الكل', value: 'all' },
        { label: 'معلمين', value: 'male' },
        { label: 'معلمات', value: 'female' },
      ];
    },
    overviewStudents() {
      const students = this.dashboardSnapshot?.students || [];

      if (this.selectedOverviewBranch === 'all') {
        return students;
      }

      return students.filter((student) => student.branchId === this.selectedOverviewBranch);
    },
    overviewAttendance() {
      const attendance = this.dashboardSnapshot?.attendance || [];

      if (this.selectedOverviewBranch === 'all') {
        return attendance;
      }

      const loginIds = new Set(this.overviewStudents.map((student) => student.loginId).filter(Boolean));

      return attendance.filter((record) => loginIds.has(record.loginId));
    },
    overviewSubmissions() {
      const submissions = this.dashboardSnapshot?.submissions || [];

      if (this.selectedOverviewBranch === 'all') {
        return submissions;
      }

      const loginIds = new Set(this.overviewStudents.map((student) => student.loginId).filter(Boolean));

      return submissions.filter((item) => loginIds.has(item.loginId));
    },
    currentWorkspaceComponent() {
      switch (this.activeMenu) {
        case 'attendance':
        case 'results':
          return AdminResultsView;
        case 'courses':
        case 'post':
        case 'tasks':
          return AdminAssessmentView;
        case 'finalexam':
          return AdminFinalExamView;
        case 'users':
          return AdminPeopleView;
        case 'notifications':
        case 'activitylog':
          return AdminCommunicationsView;
        default:
          return null;
      }
    },
    currentWorkspaceProps() {
      if (this.activeMenu === 'attendance') {
        return { embedded: true, panelMode: 'attendance' };
      }

      if (this.activeMenu === 'results') {
        return { embedded: true, panelMode: 'results' };
      }

      if (this.activeMenu === 'courses') {
        return { embedded: true, assessmentTypeOverride: 'pre' };
      }

      if (this.activeMenu === 'post') {
        return { embedded: true, assessmentTypeOverride: 'post' };
      }

      if (this.activeMenu === 'tasks') {
        return { embedded: true, assessmentTypeOverride: 'tasks' };
      }

      if (['finalexam', 'users', 'notifications', 'activitylog'].includes(this.activeMenu)) {
        return { embedded: true };
      }

      return {};
    },
    dashboardIndicators() {
      const students = this.overviewStudents;
      const submissions = this.overviewSubmissions;
      const attendance = this.overviewAttendance;
      const totalStudents = students.length || 0;
      const totalCompletedParts = students.reduce((sum, student) => sum + ((student.completedParts || []).length), 0);
      const attendanceStudents = new Set((attendance || []).map((record) => record.loginId).filter(Boolean)).size;
      const preStudents = new Set((submissions || []).filter((item) => item.assessmentType === 'pre').map((item) => item.loginId).filter(Boolean)).size;
      const postStudents = new Set((submissions || []).filter((item) => item.assessmentType === 'post').map((item) => item.loginId).filter(Boolean)).size;
      const tasksStudents = new Set((submissions || []).filter((item) => item.assessmentType === 'tasks').map((item) => item.loginId).filter(Boolean)).size;
      const completed30 = students.filter((student) => student.isCertified || (student.completedParts || []).length >= 30).length;

      return [
        { key: 'memorization', label: 'مجموع الأجزاء المقروءة', display: String(totalCompletedParts), progress: 100 },
        { key: 'attendance', label: 'الحضور', display: `${Math.round(completionRate(attendanceStudents, totalStudents))}%`, progress: completionRate(attendanceStudents, totalStudents) },
        { key: 'pre', label: 'الاختبار القبلي', display: `${Math.round(completionRate(preStudents, totalStudents))}%`, progress: completionRate(preStudents, totalStudents) },
        { key: 'post', label: 'الاختبار البعدي', display: `${Math.round(completionRate(postStudents, totalStudents))}%`, progress: completionRate(postStudents, totalStudents) },
        { key: 'tasks', label: 'المهام الأدائية', display: `${Math.round(completionRate(tasksStudents, totalStudents))}%`, progress: completionRate(tasksStudents, totalStudents) },
        { key: 'completed30', label: 'الطلاب الذين أنهوا 30 جزءًا', display: String(completed30), progress: 100 },
      ];
    },
    recentNotifications() {
      return (this.dashboardSnapshot?.notifications || []).slice(0, 3);
    },
    recentActivityLogs() {
      return (this.dashboardSnapshot?.activityLogs || []).slice(0, 3);
    },
    permissionGroups() {
      const permissions = this.dashboardSnapshot?.rolePermissions || {};

      return [
        {
          role: 'male_manager',
          label: 'مسؤول المعلمين',
          permissions: Object.entries(permissions.male_manager || {})
            .filter(([, enabled]) => enabled === true)
            .map(([key]) => key),
        },
        {
          role: 'female_manager',
          label: 'مسؤول المعلمات',
          permissions: Object.entries(permissions.female_manager || {})
            .filter(([, enabled]) => enabled === true)
            .map(([key]) => key),
        },
      ].filter((group) => group.permissions.length > 0);
    },
  },
  created() {
    this.initializeDashboard();
  },
  watch: {
    selectedLinksCourse(course) {
      this.linksDraft.youtubeUrl = course?.youtubeUrl || '';
    },
    selectedTemplateCourse(course) {
      const templates = course?.assessmentNotificationTemplates || {};

      this.templateDraft = {
        pre: templates.pre || '',
        post: templates.post || '',
        tasks: templates.tasks || '',
      };
    },
  },
  methods: {
    ...mapActions([
      'loadDashboardSnapshot',
      'addCourse',
      'fetchDashboardAccounts',
      'createDashboardAccount',
      'deleteDashboardAccount',
      'deleteCourse',
      'updateCourse',
    ]),
    openUsersCreateDialog() {
      if (this.activeMenu !== 'users') {
        return;
      }

      this.$refs.workspacePanel?.openCreateDialog?.();
    },
    openUsersEditDialog() {
      if (this.activeMenu !== 'users') {
        return;
      }

      this.$refs.workspacePanel?.openEditDialog?.();
    },
    async initializeDashboard() {
      this.panelLoading = true;

      try {
        await this.loadDashboardSnapshot();
      } finally {
        this.panelLoading = false;
      }
    },
    async openPanel(panel) {
      if (this.panelLoading) {
        return;
      }

      this.mobileMenuOpen = false;

      if (this.activeMenu === panel && this.dashboardSnapshot) {
        return;
      }

      this.panelLoading = true;

      try {
        await this.loadDashboardSnapshot();

        if (!this.dashboardError) {
          this.activeMenu = panel;
        }
      } finally {
        this.panelLoading = false;
      }
    },
    scrollToSection(targetId) {
      this.$nextTick(() => {
        const target = document.getElementById(targetId);

        if (target) {
          target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      });
    },
    async handleOverviewAction(action) {
      if (this.panelLoading || this.overviewDialogLoading) {
        return;
      }

      if (action.id === 'links') {
        this.openLinksDialog();
        return;
      }

      if (action.id === 'supervision') {
        await this.openAdminsDialog();
        return;
      }

      if (action.id === 'courses-shortcut') {
        this.openCoursesDialog();
        return;
      }

      if (action.id === 'templates') {
        this.openTemplatesDialog();
      }
    },
    async handleMenu(item) {
      this.mobileMenuOpen = false;

      if (item.mode === 'panel') {
        await this.openPanel(item.id);
        return;
      }

      this.activeMenu = 'overview';
      this.scrollToSection(item.target);
    },
    indicatorStyle(progress) {
      const normalized = Math.max(0, Math.min(100, Math.round(progress || 0)));

      return {
        '--indicator-progress': `${normalized}%`,
      };
    },
    roleLabel(role) {
      return {
        admin: 'مدير عام',
        male_manager: 'مشرف',
        female_manager: 'مشرفة',
      }[role] || role;
    },
    ensureDialogCourseSelection() {
      const [firstCourse] = this.courseDialogOptions;

      if (!this.selectedLinksCourseId || !this.courseDialogOptions.some((option) => option.value === this.selectedLinksCourseId)) {
        this.selectedLinksCourseId = firstCourse?.value || '';
      }

      if (!this.selectedTemplateCourseId || !this.courseDialogOptions.some((option) => option.value === this.selectedTemplateCourseId)) {
        this.selectedTemplateCourseId = firstCourse?.value || '';
      }
    },
    openLinksDialog() {
      this.ensureDialogCourseSelection();
      this.linksDialogOpen = true;
    },
    async openAdminsDialog() {
      this.adminError = '';
      this.adminsLoading = true;

      try {
        this.dashboardAccounts = await this.fetchDashboardAccounts();
        this.adminsDialogOpen = true;
      } catch (error) {
        this.$toast.error(error?.response?.data?.message || 'تعذر تحميل الحسابات الإشرافية');
      } finally {
        this.adminsLoading = false;
      }
    },
    openTemplatesDialog() {
      this.ensureDialogCourseSelection();
      this.templatesDialogOpen = true;
    },
    openCoursesDialog() {
      this.courseManagerTitle = '';
      this.courseManagerEditingId = '';
      this.courseManagerSubmitting = false;
      this.courseManagerDeletingId = '';
      this.coursesDialogOpen = true;
    },
    resetCourseManager() {
      this.courseManagerTitle = '';
      this.courseManagerEditingId = '';
      this.courseManagerSubmitting = false;
      this.courseManagerDeletingId = '';
      this.coursesDialogOpen = false;
    },
    startCourseEdit(course) {
      this.courseManagerEditingId = course.id;
      this.courseManagerTitle = course.title || '';
    },
    async submitCourseManager() {
      if (!this.courseManagerTitle) {
        return;
      }

      this.courseManagerSubmitting = true;

      try {
        if (this.courseManagerEditingId) {
          await this.updateCourse({
            courseId: this.courseManagerEditingId,
            updates: {
              title: this.courseManagerTitle,
            },
          });
          this.$toast.success('تم تعديل الدورة');
        } else {
          await this.addCourse({
            title: this.courseManagerTitle,
            entityType: 'course',
            youtubeUrl: '',
            taskMode: null,
          });
          this.$toast.success('تمت إضافة الدورة');
        }

        this.courseManagerTitle = '';
        this.courseManagerEditingId = '';
      } catch (error) {
        this.$toast.error(error?.response?.data?.message || 'تعذر حفظ الدورة');
      } finally {
        this.courseManagerSubmitting = false;
      }
    },
    async removeManagedCourse(courseId) {
      this.courseManagerDeletingId = courseId;

      try {
        await this.deleteCourse(courseId);

        if (this.courseManagerEditingId === courseId) {
          this.courseManagerEditingId = '';
          this.courseManagerTitle = '';
        }

        this.$toast.success('تم حذف الدورة');
      } catch (error) {
        this.$toast.error(error?.response?.data?.message || 'تعذر حذف الدورة');
      } finally {
        this.courseManagerDeletingId = '';
      }
    },
    async saveCourseLink() {
      if (!this.selectedLinksCourseId) {
        return;
      }

      this.linksSubmitting = true;

      try {
        await this.updateCourse({
          courseId: this.selectedLinksCourseId,
          updates: {
            youtubeUrl: this.linksDraft.youtubeUrl,
          },
        });
        this.$toast.success('تم حفظ الرابط');
        this.linksDialogOpen = false;
      } catch (error) {
        this.$toast.error(error?.response?.data?.message || 'تعذر حفظ الرابط');
      } finally {
        this.linksSubmitting = false;
      }
    },
    async saveNotificationTemplates() {
      if (!this.selectedTemplateCourseId) {
        return;
      }

      this.templatesSubmitting = true;

      try {
        await this.updateCourse({
          courseId: this.selectedTemplateCourseId,
          updates: {
            assessmentNotificationTemplates: { ...this.templateDraft },
          },
        });
        this.$toast.success('تم حفظ القوالب');
        this.templatesDialogOpen = false;
      } catch (error) {
        this.$toast.error(error?.response?.data?.message || 'تعذر حفظ القوالب');
      } finally {
        this.templatesSubmitting = false;
      }
    },
    resetAdminDialog() {
      this.adminError = '';
      this.adminForm = {
        role: 'male_manager',
        name: '',
        loginCode: '',
      };
      this.adminsDialogOpen = false;
    },
    async submitDashboardAccount() {
      this.adminError = '';

      if (!this.adminForm.name || !this.adminForm.loginCode) {
        this.adminError = 'أدخل الاسم ورقم الدخول.';
        return;
      }

      this.adminSubmitting = true;

      try {
        const created = await this.createDashboardAccount({ ...this.adminForm });
        this.dashboardAccounts = [...this.dashboardAccounts, created];
        this.$toast.success('تمت إضافة الحساب الإشرافي');
        this.adminForm = {
          role: 'male_manager',
          name: '',
          loginCode: '',
        };
      } catch (error) {
        this.adminError = error?.response?.data?.message || 'تعذر إضافة الحساب الإشرافي';
      } finally {
        this.adminSubmitting = false;
      }
    },
    async removeDashboardAccount(accountId) {
      this.adminDeletingId = accountId;

      try {
        await this.deleteDashboardAccount(accountId);
        this.dashboardAccounts = this.dashboardAccounts.filter((account) => account.id !== accountId);
        this.$toast.success('تم حذف الحساب');
      } catch (error) {
        this.$toast.error(error?.response?.data?.message || 'تعذر حذف الحساب');
      } finally {
        this.adminDeletingId = '';
      }
    },
  },
};
</script>

<style scoped>
.dashboard-page {
  min-height: 100vh;
  direction: rtl;
  background: linear-gradient(180deg, #f8fbfb 0%, #eef5f5 100%);
  color: #08384a;
}

.dashboard-sidebar {
  position: fixed;
  top: 0;
  right: 0;
  z-index: 20;
  display: flex;
  flex-direction: column;
  width: 336px;
  height: 100vh;
  padding: 22px 22px 28px;
  border-left: 1px solid rgba(214, 229, 233, 0.88);
  background: #fff;
  box-shadow: 10px 0 35px rgba(15, 23, 42, 0.03);
  overflow-y: auto;
}

.dashboard-sidebar__brand {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 6px 6px 20px;
  color: inherit;
  text-decoration: none;
}

.dashboard-sidebar__logo {
  width: auto;
  height: 40px;
  object-fit: contain;
  filter: brightness(0) saturate(100%) invert(31%) sepia(53%) saturate(1050%) hue-rotate(154deg) brightness(91%) contrast(94%) drop-shadow(0 8px 18px rgba(8, 65, 89, 0.12));
}

.dashboard-sidebar__title {
  color: #0f172a;
  font-size: 1.24rem;
  font-weight: 900;
}

.dashboard-nav {
  display: grid;
  gap: 6px;
  margin-top: 10px;
}

.dashboard-nav__divider {
  height: 1px;
  margin: 12px 18px;
  background: rgba(210, 225, 230, 0.9);
}

.dashboard-nav__item {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: flex-start;
  width: 100%;
  padding: 14px 28px 14px 54px;
  border: 0;
  border-radius: 18px;
  background: transparent;
  color: #08384a;
  text-align: right;
  cursor: pointer;
  transition: 0.2s ease;
}

.dashboard-nav__item:disabled {
  cursor: wait;
  opacity: 0.72;
}

.dashboard-nav__item:hover,
.dashboard-nav__item--active {
  background: rgba(16, 118, 153, 0.06);
}

.dashboard-nav__icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 24px;
  height: 24px;
  color: #107699;
  flex: 0 0 24px;
}

.dashboard-nav__icon :deep(.v-icon) {
  font-size: 22px !important;
  color: inherit !important;
}

.dashboard-nav__item--active .dashboard-nav__icon {
  color: #0b6f8c;
}

.dashboard-nav__copy {
  display: inline-flex;
  align-items: center;
  justify-content: flex-end;
  width: 100%;
  gap: 16px;
}

.dashboard-nav__label {
  flex: 1;
  font-size: 1.05rem;
  font-weight: 500;
  text-align: right;
}

.dashboard-nav__dot {
  position: absolute;
  left: 18px;
  top: 50%;
  transform: translateY(-50%);
  width: 14px;
  height: 14px;
  border-radius: 50%;
  background: #cfe3e8;
}

.dashboard-main {
  min-height: 100vh;
  margin-right: 336px;
  padding: 24px 28px 36px;
}

.dashboard-topbar {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 16px;
  margin-bottom: 24px;
  padding: 18px 20px;
  border-radius: 32px;
  border: 1px solid rgba(255, 255, 255, 0.7);
  background: rgba(255, 255, 255, 0.9);
  box-shadow: 0 18px 50px rgba(15, 23, 42, 0.06);
  backdrop-filter: blur(12px);
}

.dashboard-topbar__mobile {
  display: none;
}

.dashboard-topbar__label {
  color: #64748b;
  font-size: 0.75rem;
  font-weight: 700;
}

.dashboard-topbar__welcome {
  margin-inline-start: 0;
  margin-inline-end: auto;
  text-align: right;
}

.dashboard-topbar__actions {
  display: inline-flex;
  align-items: center;
  gap: 12px;
  margin-inline-start: 18px;
}

.dashboard-topbar__action {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-height: 50px;
  padding: 0 28px;
  border: 0;
  border-radius: 999px;
  background: linear-gradient(180deg, #1e809b 0%, #146d88 100%);
  color: #fff;
  font-size: 1rem;
  font-weight: 900;
  box-shadow: 0 10px 24px rgba(18, 96, 119, 0.18);
  cursor: pointer;
  white-space: nowrap;
}

.dashboard-topbar__action--ghost {
  border: 1px solid rgba(20, 109, 136, 0.18);
  background: #fff;
  color: #1a6179;
  box-shadow: none;
}

.dashboard-topbar__name {
  margin-top: 4px;
  color: #0f172a;
  font-size: 1rem;
  font-weight: 900;
}

.dashboard-icon-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 42px;
  height: 42px;
  border-radius: 999px;
  border: 1px solid rgba(16, 118, 153, 0.16);
  background: #fff;
  color: #08384a;
}

.dashboard-error {
  margin-bottom: 16px;
  padding: 14px 18px;
  border-radius: 20px;
  border: 1px solid rgba(220, 38, 38, 0.2);
  background: rgba(220, 38, 38, 0.05);
  color: #b91c1c;
  font-size: 0.92rem;
  font-weight: 600;
}

.dashboard-section {
  margin-bottom: 24px;
}

.dashboard-card {
  border-radius: 28px;
  border: 1px solid rgba(255, 255, 255, 0.8);
  background: rgba(255, 255, 255, 0.95);
  box-shadow: 0 18px 45px rgba(15, 23, 42, 0.05);
  padding: 24px;
}

.dashboard-card--header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  margin-bottom: 22px;
}

.dashboard-card__title {
  margin: 0;
  color: #0f172a;
  font-size: 1rem;
  font-weight: 900;
}

.dashboard-card--overview-header {
  display: grid;
  gap: 18px;
  padding: 24px 28px;
  direction: rtl;
}

.dashboard-overview-header__top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 18px;
}

.dashboard-card__title--overview {
  font-size: 1.55rem;
}

.dashboard-overview-actions {
  display: flex;
  flex-wrap: wrap;
  justify-content: flex-end;
  gap: 16px;
  direction: rtl;
}

.dashboard-overview-actions--inside {
  padding-top: 4px;
}

.dashboard-overview-action {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-direction: row-reverse;
  gap: 10px;
  min-height: 54px;
  padding: 0 24px;
  border-radius: 999px;
  border: 1px solid rgba(186, 218, 230, 0.92);
  background: #fff;
  color: #123f56;
  font-size: 1rem;
  font-weight: 900;
  box-shadow: 0 10px 24px rgba(10, 72, 94, 0.05);
}

.dashboard-overview-filter {
  width: min(180px, 100%);
}

.dashboard-overview-filter__select :deep(.v-input__slot) {
  min-height: 46px !important;
  border-radius: 18px !important;
  box-shadow: none !important;
  direction: rtl;
}

.dashboard-overview-filter__select :deep(input),
.dashboard-overview-filter__select :deep(.v-select__selection),
.dashboard-overview-filter__select :deep(.v-select__selections) {
  text-align: right;
  justify-content: flex-end;
}

.dashboard-overview-filter__select :deep(.v-input__append-inner) {
  margin-top: 0 !important;
  margin-right: auto !important;
  margin-left: 0 !important;
}

.dashboard-card--indicators {
  padding: 34px 28px 18px;
}

.dashboard-indicators-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 34px 18px;
}

.dashboard-indicator-card {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
  text-align: center;
}

.dashboard-indicator-ring {
  position: relative;
  width: 184px;
  height: 184px;
  border-radius: 50%;
  display: grid;
  place-items: center;
  background:
    radial-gradient(circle, rgba(255, 255, 255, 0.34) 0%, rgba(64, 181, 208, 0.22) 18%, rgba(11, 103, 126, 0.22) 38%, rgba(8, 65, 89, 0.1) 58%, transparent 76%),
    conic-gradient(from 180deg, #0f7291 var(--indicator-progress), rgba(184, 205, 214, 0.42) 0);
  box-shadow: 0 0 14px rgba(93, 205, 227, 0.18);
}

.dashboard-indicator-ring::before {
  content: '';
  position: absolute;
  inset: 12px;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.22);
}

.dashboard-indicator-ring__inner {
  position: relative;
  z-index: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  width: 66%;
  height: 66%;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(255, 255, 255, 0.96) 0%, rgba(244, 251, 253, 0.88) 56%, rgba(233, 245, 249, 0.28) 100%);
  box-shadow: inset 0 1px 14px rgba(255, 255, 255, 0.92);
  color: #0a4c61;
  font-size: 2rem;
  font-weight: 900;
  letter-spacing: -0.04em;
}

.dashboard-indicator-card__label {
  max-width: 11rem;
  font-weight: 900;
  line-height: 1.9;
  color: #08384a;
}

.dashboard-section__heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  margin-bottom: 18px;
}

.dashboard-section__heading h2 {
  margin: 0;
  color: #0f172a;
  font-size: 1.25rem;
  font-weight: 900;
}

.dashboard-links-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16px;
}

.dashboard-link-card {
  display: block;
  padding: 18px;
  border-radius: 22px;
  border: 1px solid rgba(148, 163, 184, 0.18);
  background: rgba(255, 255, 255, 0.82);
  text-align: right;
  text-decoration: none;
  cursor: pointer;
  transition: 0.18s ease;
}

.dashboard-link-card:disabled {
  cursor: wait;
  opacity: 0.72;
}

.dashboard-link-card:hover {
  transform: translateY(-2px);
  border-color: rgba(15, 118, 110, 0.26);
  box-shadow: 0 18px 34px -26px rgba(15, 23, 42, 0.45);
}

.dashboard-link-card__icon {
  display: grid;
  place-items: center;
  width: 46px;
  height: 46px;
  border-radius: 16px;
  background: linear-gradient(135deg, #107699, #084159);
  color: #fff;
}

.dashboard-link-card__title {
  margin-top: 16px;
  color: #0f172a;
  font-weight: 900;
}

.dashboard-grid {
  display: grid;
  grid-template-columns: minmax(0, 1.35fr) minmax(300px, 0.8fr);
  gap: 18px;
}

.dashboard-workspace-panel {
  border-radius: 28px;
  border: 1px solid rgba(255, 255, 255, 0.8);
  background: rgba(255, 255, 255, 0.95);
  box-shadow: 0 18px 45px rgba(15, 23, 42, 0.05);
  overflow: hidden;
}

.dashboard-loader-shell {
  display: grid;
  place-items: center;
  min-height: 540px;
  padding: 40px 24px;
  border-radius: 28px;
  border: 1px solid rgba(255, 255, 255, 0.8);
  background:
    radial-gradient(circle at top, rgba(87, 197, 221, 0.16), transparent 32%),
    linear-gradient(180deg, rgba(255, 255, 255, 0.96) 0%, rgba(241, 248, 250, 0.98) 100%);
  box-shadow: 0 18px 45px rgba(15, 23, 42, 0.05);
}

.dashboard-loader-shell__inner {
  display: grid;
  justify-items: center;
  gap: 16px;
  text-align: center;
}

.dashboard-loader-shell__title {
  color: #0a4c61;
  font-size: 1.08rem;
  font-weight: 900;
}

.dashboard-loader-shell__text {
  color: #5b7380;
  font-size: 0.94rem;
  font-weight: 700;
}

.loader {
  width: 50px;
  aspect-ratio: 1;
  display: grid;
}

.loader::before,
.loader::after {
  content: '';
  grid-area: 1/1;
  --c: no-repeat radial-gradient(farthest-side, #0f7291 92%, #0000);
  background:
    var(--c) 50% 0,
    var(--c) 50% 100%,
    var(--c) 100% 50%,
    var(--c) 0 50%;
  background-size: 12px 12px;
  animation: dashboard-loader-spin 1s infinite;
}

.loader::before {
  margin: 4px;
  filter: hue-rotate(28deg) saturate(1.2);
  background-size: 8px 8px;
  animation-timing-function: linear;
}

@keyframes dashboard-loader-spin {
  100% {
    transform: rotate(.5turn);
  }
}

.dashboard-grid__main {
  display: grid;
  gap: 18px;
}

.dashboard-grid__side {
  display: grid;
  gap: 18px;
}

.dashboard-card--sticky {
  position: sticky;
  top: 24px;
}

.dashboard-empty-state {
  padding: 24px;
  border-radius: 22px;
  border: 1px dashed rgba(148, 163, 184, 0.42);
  background: rgba(255, 255, 255, 0.56);
  color: #64748b;
  text-align: center;
}

.dashboard-stack-list {
  display: grid;
  gap: 12px;
}

.dashboard-stack-item {
  padding: 16px;
  border-radius: 20px;
  border: 1px solid rgba(148, 163, 184, 0.16);
  background: rgba(248, 250, 252, 0.84);
}

.dashboard-stack-item__title {
  color: #0f172a;
  font-weight: 800;
}

.dashboard-stack-item__text {
  margin-top: 8px;
  color: #475569;
  line-height: 1.8;
}

.dashboard-stack-item__meta {
  margin-top: 8px;
  color: #64748b;
  font-size: 0.8rem;
}

.dashboard-stack-item__row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.dashboard-status-badge {
  padding: 5px 10px;
  border-radius: 999px;
  font-size: 0.74rem;
  font-weight: 800;
}

.dashboard-status-badge--success {
  background: rgba(16, 185, 129, 0.12);
  color: #047857;
}

.dashboard-status-badge--warning {
  background: rgba(249, 115, 22, 0.12);
  color: #c2410c;
}

.dashboard-permissions-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
  gap: 16px;
}

.dashboard-dialog-card {
  border-radius: 28px !important;
}

.dashboard-dialog-card--panel {
  overflow: hidden;
}

.dashboard-course-manager {
  border-radius: 34px !important;
}

.dashboard-course-manager__header {
  border-bottom: 1px solid rgba(214, 229, 238, 0.95);
}

.dashboard-course-manager__header .dashboard-dialog-card__title {
  color: #0e3f59;
  font-size: 2rem;
}

.dashboard-course-manager__body {
  background: #fcfeff;
}

.dashboard-course-manager__toolbar {
  display: grid;
  grid-template-columns: 150px minmax(0, 1fr);
  gap: 18px;
  align-items: center;
  margin-bottom: 18px;
}

.dashboard-course-manager__submit {
  min-height: 54px !important;
  border-radius: 999px !important;
  font-size: 1rem !important;
  font-weight: 900 !important;
  letter-spacing: 0 !important;
  box-shadow: none !important;
}

.dashboard-course-manager__submit :deep(.v-btn__content) {
  display: inline-flex;
  flex-direction: row-reverse;
  gap: 8px;
}

.dashboard-course-manager__input :deep(.v-input__slot) {
  min-height: 58px !important;
  border-width: 2px !important;
  border-color: #1a86a5 !important;
  border-radius: 22px !important;
  box-shadow: 0 0 0 3px rgba(26, 134, 165, 0.12) !important;
}

.dashboard-course-manager__input :deep(input) {
  text-align: right;
  color: #0f3550;
  font-weight: 700;
}

.dashboard-course-manager__list-shell {
  padding: 14px;
  border: 1px solid #e3edf3;
  border-radius: 26px;
  background: #f7fbfd;
}

.dashboard-course-manager__list {
  display: grid;
  gap: 12px;
  max-height: 360px;
  overflow-y: auto;
  padding-inline-end: 4px;
}

.dashboard-course-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 18px;
  padding: 14px 18px;
  border: 1px solid #e4edf3;
  border-radius: 22px;
  background: #fff;
}

.dashboard-course-row--editing {
  border-color: #97c8da;
  box-shadow: 0 0 0 3px rgba(151, 200, 218, 0.18);
}

.dashboard-course-row__title {
  flex: 1;
  color: #113d57;
  font-size: 1.05rem;
  font-weight: 800;
  text-align: right;
}

.dashboard-course-row__actions {
  display: inline-flex;
  align-items: center;
  gap: 10px;
}

.dashboard-course-row__icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 42px;
  height: 42px;
  border: 1px solid #c6e1ea;
  border-radius: 16px;
  background: #fff;
  color: #0d4a62;
}

.dashboard-course-row__icon:disabled {
  opacity: 0.5;
}

.dashboard-course-row__icon--delete {
  border-color: transparent;
  color: #ff3b30;
}

.dashboard-course-manager__footer {
  display: flex;
  justify-content: flex-start;
  border-top: 1px solid rgba(214, 229, 238, 0.95);
}

.dashboard-course-manager__cancel {
  min-height: 52px;
  padding: 0 28px !important;
  border-radius: 999px !important;
  border-color: #c6e1ea !important;
  color: #103f56 !important;
  font-size: 1rem !important;
  font-weight: 900 !important;
}

.dashboard-supervision-manager {
  border-radius: 34px !important;
}

.dashboard-supervision-manager__header {
  border-bottom: 1px solid rgba(214, 229, 238, 0.95);
}

.dashboard-supervision-manager__header .dashboard-dialog-card__title {
  color: #0e3f59;
  font-size: 2rem;
}

.dashboard-supervision-manager__body {
  background: #fcfeff;
}

.dashboard-supervision-manager__list-shell {
  margin-bottom: 18px;
  padding: 14px;
  border: 1px solid #e3edf3;
  border-radius: 26px;
  background: #f7fbfd;
}

.dashboard-admins-stack--supervision {
  gap: 12px;
}

.dashboard-admin-card--supervision {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  align-items: center;
  gap: 16px;
  padding: 12px 14px;
  border-radius: 22px;
  border: 1px solid #d9e8f0;
  background: #fff;
}

.dashboard-admin-card__content--supervision {
  text-align: right;
}

.dashboard-supervision-form {
  display: grid;
  gap: 18px;
}

.dashboard-supervision-field__label {
  display: block;
  margin: 0 0 10px;
  color: #4f6d83;
  font-size: 0.98rem;
  font-weight: 800;
}

.dashboard-supervision-field__input :deep(.v-input__slot) {
  min-height: 52px !important;
  border-radius: 18px !important;
  border-color: #cfe1eb !important;
  box-shadow: none !important;
}

.dashboard-supervision-field__input :deep(input),
.dashboard-supervision-field__input :deep(.v-select__selection),
.dashboard-supervision-field__input :deep(.v-select__selections) {
  text-align: right;
  justify-content: flex-end;
  color: #103f56;
  font-weight: 700;
}

.dashboard-supervision-field__input :deep(.v-input__append-inner) {
  margin-top: 0 !important;
  margin-right: auto !important;
  margin-left: 0 !important;
}

.dashboard-supervision-manager__footer {
  display: flex;
  align-items: center;
  justify-content: flex-start;
  gap: 14px;
  border-top: 1px solid rgba(214, 229, 238, 0.95);
}

.dashboard-supervision-manager__submit {
  min-height: 52px !important;
  padding: 0 30px !important;
  border-radius: 999px !important;
  font-size: 1rem !important;
  font-weight: 900 !important;
  letter-spacing: 0 !important;
  box-shadow: none !important;
}

.dashboard-dialog-card__header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
  margin-bottom: 20px;
}

.dashboard-dialog-card__header--panel {
  margin-bottom: 0;
  border-bottom: 1px solid rgba(226, 232, 240, 0.8);
}

.dashboard-dialog-card__eyebrow {
  color: #6b7e8f;
  font-size: 0.82rem;
  font-weight: 800;
}

.dashboard-dialog-card__title {
  margin: 6px 0 0;
  color: #0f172a;
  font-size: 1.3rem;
  font-weight: 900;
}

.dashboard-dialog-card__field {
  margin-bottom: 16px;
}

.dashboard-dialog-card__actions {
  display: flex;
  align-items: center;
  justify-content: flex-start;
  gap: 12px;
  margin-top: 20px;
}

.dashboard-admins-list {
  margin-bottom: 16px;
}

.dashboard-admins-stack {
  display: grid;
  gap: 10px;
}

.dashboard-admin-card {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 14px 16px;
  border: 1px solid rgba(203, 213, 225, 0.65);
  border-radius: 18px;
  background: rgba(248, 250, 252, 0.8);
}

.dashboard-admin-card__name {
  color: #0f172a;
  font-weight: 800;
}

.dashboard-admin-card__meta {
  margin-top: 4px;
  color: #64748b;
  font-size: 0.82rem;
}

.dashboard-dialog-form-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 12px;
}

.dashboard-dialog-error {
  margin-top: 14px;
  color: #b91c1c;
  font-size: 0.88rem;
  font-weight: 700;
}

.dashboard-template-grid {
  display: grid;
  gap: 12px;
}

.dashboard-embedded-dialog {
  box-shadow: 0 24px 60px rgba(15, 23, 42, 0.16);
  border-radius: 28px;
}

.dashboard-permission-card {
  padding: 16px;
  border-radius: 22px;
  border: 1px solid rgba(148, 163, 184, 0.18);
  background: rgba(248, 250, 252, 0.84);
}

.dashboard-permission-card__title {
  color: #0f172a;
  font-weight: 900;
  margin-bottom: 12px;
}

.dashboard-chip-wrap {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.dashboard-chip {
  display: inline-flex;
  align-items: center;
  padding: 7px 12px;
  border-radius: 999px;
  background: rgba(15, 118, 110, 0.08);
  color: #0f766e;
  font-size: 0.8rem;
  font-weight: 700;
}

.dashboard-card :deep(.upload-card) {
  min-height: 0;
  border: 0;
  background: transparent;
  box-shadow: none;
  padding: 0;
}

.dashboard-backdrop {
  position: fixed;
  inset: 0;
  z-index: 15;
  background: rgba(15, 23, 42, 0.24);
}

@media (max-width: 1200px) {
  .dashboard-indicators-grid,
  .dashboard-links-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 1024px) {
  .dashboard-sidebar {
    transform: translateX(100%);
    transition: transform 0.25s ease;
  }

  .dashboard-sidebar--open {
    transform: translateX(0);
  }

  .dashboard-main {
    margin-right: 0;
    padding: 20px 16px 28px;
  }

  .dashboard-topbar__mobile {
    display: block;
  }

  .dashboard-grid {
    grid-template-columns: 1fr;
  }

  .dashboard-card--sticky {
    position: static;
  }
}

@media (max-width: 700px) {
  .dashboard-topbar,
  .dashboard-card--header,
  .dashboard-card--overview-header {
    flex-direction: column;
    align-items: stretch;
  }

  .dashboard-overview-actions {
    flex-direction: column;
  }

  .dashboard-overview-header__top,
  .dashboard-dialog-form-grid {
    grid-template-columns: 1fr;
    display: grid;
  }

  .dashboard-course-manager__toolbar {
    grid-template-columns: 1fr;
  }

  .dashboard-course-row {
    flex-direction: column-reverse;
    align-items: stretch;
  }

  .dashboard-course-row__actions,
  .dashboard-course-manager__footer,
  .dashboard-supervision-manager__footer {
    justify-content: flex-end;
  }

  .dashboard-indicators-grid,
  .dashboard-links-grid {
    grid-template-columns: 1fr;
  }

  .dashboard-indicator-ring {
    width: 148px;
    height: 148px;
  }

  .dashboard-indicator-ring__inner {
    font-size: 1.7rem;
  }
}
</style>
