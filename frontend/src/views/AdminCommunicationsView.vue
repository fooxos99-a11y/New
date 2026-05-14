<template>
  <v-container class="py-8">
    <v-row>
      <v-col cols="12">
        <v-card outlined class="pa-6 page-card">
          <div class="d-flex flex-wrap align-center justify-space-between mb-6 page-gap">
            <div>
              <div class="text-overline mb-2">
                الاتصالات الإدارية
              </div>
              <h1 class="text-h5 font-weight-bold mb-2">
                الإشعارات وسجل النشاط
              </h1>
              <p class="text-body-2 text--secondary mb-0">
                إرسال التنبيهات ومراجعة النشاط من Laravel مباشرة.
              </p>
            </div>
            <v-btn v-if="!embedded" text color="primary" :to="{ name: 'dashboard' }">
              رجوع للوحة
            </v-btn>
          </div>

          <v-row>
            <v-col cols="12" md="5">
              <v-card outlined class="pa-4 inner-card mb-4">
                <div class="text-subtitle-1 font-weight-bold mb-3">
                  إرسال إشعار
                </div>
                <v-text-field v-model="notificationForm.title" label="العنوان" dense outlined />
                <v-textarea v-model="notificationForm.message" label="النص" rows="4" outlined />
                <v-select
                  v-model="notificationForm.targetBranchId"
                  :items="branchOptions"
                  item-text="label"
                  item-value="value"
                  :menu-props="$dropdownMenuProps"
                  label="الفرع المستهدف"
                  dense
                  outlined
                />
                <v-select
                  v-model="notificationForm.targetLoginIds"
                  :items="targetStudentOptions"
                  item-text="label"
                  item-value="value"
                  :menu-props="$dropdownMenuProps"
                  label="طلاب محددون"
                  dense
                  outlined
                  multiple
                  chips
                />
                <v-btn color="primary" block @click="submitNotification">
                  إرسال
                </v-btn>
              </v-card>

              <v-card outlined class="pa-4 inner-card">
                <div class="text-subtitle-1 font-weight-bold mb-3">
                  إضافة سجل نشاط
                </div>
                <v-text-field v-model="activityForm.action" label="العملية" dense outlined />
                <v-text-field v-model="activityForm.target" label="الهدف" dense outlined />
                <v-select
                  v-model="activityForm.status"
                  :items="statusOptions"
                  :menu-props="$dropdownMenuProps"
                  label="الحالة"
                  dense
                  outlined
                />
                <v-textarea v-model="activityForm.details" label="التفاصيل" rows="3" outlined />
                <v-text-field v-model="activityForm.actorName" label="اسم المنفذ" dense outlined />
                <v-text-field v-model="activityForm.actorRole" label="الدور" dense outlined />
                <v-btn color="primary" block @click="submitActivityLog">
                  حفظ السجل
                </v-btn>
              </v-card>
            </v-col>

            <v-col cols="12" md="7">
              <v-card outlined class="pa-4 inner-card mb-4">
                <div class="d-flex flex-wrap align-center justify-space-between mb-3 page-gap">
                  <div class="text-subtitle-1 font-weight-bold">
                    الإشعارات الحالية
                  </div>
                  <v-btn small text color="primary" @click="reloadNotifications">
                    تحديث
                  </v-btn>
                </div>
                <div v-if="notifications.length === 0" class="text-body-2 text--secondary">
                  لا توجد إشعارات.
                </div>
                <div v-else class="list-grid">
                  <div v-for="notification in notifications" :key="notification.id" class="list-item">
                    <div class="d-flex flex-wrap align-center justify-space-between mb-2 page-gap">
                      <div>
                        <div class="font-weight-bold">
                          {{ notification.title }}
                        </div>
                        <div class="text-caption text--secondary">
                          {{ notification.createdAt }}
                        </div>
                      </div>
                      <v-btn x-small text color="error" @click="removeNotification(notification.id)">
                        حذف
                      </v-btn>
                    </div>
                    <div class="text-body-2 mb-2">
                      {{ notification.message }}
                    </div>
                    <div class="text-caption text--secondary">
                      {{ notification.targetBranchId || 'كل الفروع' }}
                    </div>
                  </div>
                </div>
              </v-card>

              <v-card outlined class="pa-4 inner-card">
                <div class="d-flex flex-wrap align-center justify-space-between mb-3 page-gap">
                  <div class="text-subtitle-1 font-weight-bold">
                    سجل النشاط
                  </div>
                  <v-btn small text color="primary" @click="reloadActivityLogs">
                    تحديث
                  </v-btn>
                </div>
                <div v-if="activityLogs.length === 0" class="text-body-2 text--secondary">
                  لا توجد سجلات نشاط.
                </div>
                <div v-else class="list-grid">
                  <div v-for="log in activityLogs" :key="log.id" class="list-item">
                    <div class="d-flex flex-wrap align-center justify-space-between mb-2 page-gap">
                      <div class="font-weight-bold">
                        {{ log.action }}
                      </div>
                      <v-chip x-small :color="log.status === 'نجحت' ? 'green' : 'orange'" text-color="white">
                        {{ log.status }}
                      </v-chip>
                    </div>
                    <div class="text-body-2 mb-1">
                      {{ log.target }}
                    </div>
                    <div class="text-caption text--secondary mb-1">
                      {{ log.actorName || 'بدون اسم' }} - {{ log.actorRole || 'بدون دور' }}
                    </div>
                    <div class="text-caption text--secondary">
                      {{ log.details }}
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
</template>

<script>
import { mapActions, mapState } from 'vuex';

const emptyNotification = () => ({
  title: '',
  message: '',
  targetBranchId: null,
  targetLoginIds: [],
  createdByName: 'مشرف النظام',
  createdByRole: 'admin',
});

const emptyActivity = () => ({
  action: '',
  target: '',
  status: 'نجحت',
  details: '',
  actorName: 'مشرف النظام',
  actorRole: 'admin',
});

export default {
  name: 'AdminCommunicationsView',
  props: {
    embedded: {
      type: Boolean,
      default: false,
    },
  },
  data() {
    return {
      notificationForm: emptyNotification(),
      activityForm: emptyActivity(),
      branchOptions: [
        { label: 'كل الفروع', value: null },
        { label: 'معلمين', value: 'male' },
        { label: 'معلمات', value: 'female' },
      ],
      statusOptions: ['نجحت', 'فشلت', 'ألغيت'],
    };
  },
  computed: {
    ...mapState(['dashboardSnapshot']),
    notifications() {
      return this.dashboardSnapshot?.notifications || [];
    },
    activityLogs() {
      return this.dashboardSnapshot?.activityLogs || [];
    },
    targetStudentOptions() {
      const targetBranch = this.notificationForm.targetBranchId;
      const students = this.dashboardSnapshot?.students || [];

      return students
        .filter((student) => !targetBranch || student.branchId === targetBranch)
        .map((student) => ({
          label: `${student.name} (${student.loginId})`,
          value: student.loginId,
        }));
    },
  },
  created() {
    this.loadDashboardSnapshot();
  },
  methods: {
    ...mapActions(['loadDashboardSnapshot', 'addNotification', 'deleteNotification', 'addActivityLog', 'reloadActivityLogs', 'reloadNotifications']),
    async submitNotification() {
      try {
        await this.addNotification({ ...this.notificationForm });
        this.notificationForm = emptyNotification();
        this.$toast.success('تم إرسال الإشعار');
      } catch (error) {
        this.$toast.error(error?.response?.data?.message || 'تعذر إرسال الإشعار');
      }
    },
    async removeNotification(notificationId) {
      try {
        await this.deleteNotification(notificationId);
        this.$toast.success('تم حذف الإشعار');
      } catch (error) {
        this.$toast.error(error?.response?.data?.message || 'تعذر حذف الإشعار');
      }
    },
    async submitActivityLog() {
      try {
        await this.addActivityLog({ ...this.activityForm });
        this.activityForm = emptyActivity();
        this.$toast.success('تم حفظ السجل');
      } catch (error) {
        this.$toast.error(error?.response?.data?.message || 'تعذر حفظ السجل');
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