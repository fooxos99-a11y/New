import Vue from 'vue';
import Vuetify from 'vuetify';
import 'vuetify/dist/vuetify.min.css';

Vue.use(Vuetify);

export default new Vuetify({
  rtl: true,
  lang: {
    current: 'ar',
    locales: {
      ar: {
        noDataText: 'لاتوجد بيانات',
      },
    },
  },
  theme: {
    themes: {
      light: {
        primary: '#0f766e',
        secondary: '#164e63',
        accent: '#ea580c',
      },
    },
  },
});