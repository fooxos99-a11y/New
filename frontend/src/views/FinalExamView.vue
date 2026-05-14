<template>
  <v-container class="py-8">
    <v-card outlined class="pa-6 page-card">
      <div class="d-flex flex-wrap align-center justify-space-between mb-4 page-gap">
        <div>
          <div class="text-overline mb-2">الاختبار النهائي</div>
          <h1 class="text-h5 font-weight-bold">حالة الاختبار النهائي</h1>
        </div>
        <v-btn text color="primary" :to="{ name: 'home' }">الرئيسية</v-btn>
      </div>

      <v-row>
        <v-col cols="12" md="6">
          <v-card outlined class="pa-4 item-card fill-height">
            <div class="font-weight-bold mb-3">الإعدادات</div>
            <div v-for="branch in settingsRows" :key="branch.id" class="mb-3">
              <div class="font-weight-medium">{{ branch.label }}</div>
              <div class="text-caption text--secondary">{{ branch.isEnabled ? 'مفعل' : 'مغلق' }} | الإغلاق: {{ branch.closesAt || 'غير محدد' }}</div>
            </div>
          </v-card>
        </v-col>
        <v-col cols="12" md="6">
          <v-card outlined class="pa-4 item-card fill-height">
            <div class="font-weight-bold mb-3">الملخص</div>
            <div class="text-body-2 mb-2">الأسئلة: {{ questions.length }}</div>
            <div class="text-body-2">الاستجابات: {{ submissions.length }}</div>
          </v-card>
        </v-col>
      </v-row>
    </v-card>
  </v-container>
</template>

<script>
import { mapActions, mapState } from 'vuex';

export default {
  name: 'FinalExamView',
  computed: {
    ...mapState(['dashboardSnapshot']),
    questions() {
      return this.dashboardSnapshot?.finalExamQuestions || [];
    },
    submissions() {
      return this.dashboardSnapshot?.finalExamSubmissions || [];
    },
    settingsRows() {
      const settings = this.dashboardSnapshot?.finalExamSettings || {};

      return [
        { id: 'male', label: 'معلمين', ...settings.male },
        { id: 'female', label: 'معلمات', ...settings.female },
      ];
    },
  },
  created() {
    this.loadDashboardSnapshot();
  },
  methods: {
    ...mapActions(['loadDashboardSnapshot']),
  },
};
</script>

<style scoped>
.page-card,
.item-card {
  border-radius: 24px;
}

.page-gap {
  gap: 12px;
}
</style>