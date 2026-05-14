import Vue from 'vue';
import Toast from 'vue-toastification';
import 'vue-toastification/dist/index.css';
import App from './App.vue';
import router from './router';
import store from './store';
import vuetify from './plugins/vuetify';
import './plugins/validation';
import './styles/main.css';

Vue.config.productionTip = false;
Vue.use(Toast, {
  position: 'top-center',
  timeout: 3000,
  closeButton: false,
  hideProgressBar: true,
  newestOnTop: true,
  maxToasts: 4,
  pauseOnHover: false,
  pauseOnFocusLoss: false,
  draggable: false,
  rtl: true,
  toastClassName: 'app-toast',
  bodyClassName: 'app-toast__body',
  containerClassName: 'app-toast-container',
});
Vue.prototype.$dropdownMenuProps = Object.freeze({
  offsetY: true,
  contentClass: 'app-dropdown-menu',
  closeOnContentClick: true,
});

new Vue({
  router,
  store,
  vuetify,
  render: (h) => h(App),
}).$mount('#app');