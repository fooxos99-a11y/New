<template>
  <div class="landing-page">
    <header class="landing-header" :class="{ 'landing-header--scrolled': scrolled }">
      <div class="landing-shell landing-header__inner">
        <a href="#home" class="brand-mark">
          <div class="brand-mark__logos">
            <img
              src="/شعار-الجمعية.png"
              alt="شعار الجمعية"
              class="site-logo"
              :class="scrolled ? 'site-logo--scrolled' : 'site-logo--top'"
            >
            <img
              src="/اللوقو-شفاف.png"
              alt="شعار برنامج رخصة ممارس"
              class="site-logo"
              :class="scrolled ? 'site-logo--scrolled' : 'site-logo--top'"
            >
          </div>
          <div class="brand-mark__text" :class="{ 'brand-mark__text--light': !scrolled }">
            <div class="brand-mark__title">برنامج رخصة ممارس</div>
          </div>
        </a>

        <nav class="landing-nav">
          <a v-for="item in navItems" :key="item.href" :href="item.href">{{ item.label }}</a>
        </nav>

        <div class="landing-header__actions">
          <div class="account-menu" @click.stop>
            <button type="button" class="header-icon-link" :aria-label="isAuthenticated ? 'الحساب' : 'التسجيل'" @click="handleAccountClick">
              <svg viewBox="0 0 24 24" class="header-icon-svg" aria-hidden="true">
                <circle cx="12" cy="8" r="3.25" fill="none" stroke="currentColor" stroke-width="1.9" />
                <path
                  d="M6.75 18.25c0-2.7 2.35-4.75 5.25-4.75s5.25 2.05 5.25 4.75"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="1.9"
                  stroke-linecap="round"
                />
              </svg>
            </button>

            <transition name="mobile-menu-fade">
              <div v-if="accountMenuOpen && isAuthenticated" class="account-menu__panel">
                <div class="account-menu__name">{{ profileName }}</div>
                <button type="button" class="account-menu__item" @click="openProfileDialog">
                  <span>الملف الشخصي</span>
                </button>
                <button type="button" class="account-menu__item" @click="goToDashboard">
                  <span>لوحة التحكم</span>
                </button>
                <button type="button" class="account-menu__item account-menu__item--danger" @click="submitLogout">
                  <span>تسجيل الخروج</span>
                </button>
              </div>
            </transition>
          </div>

          <button type="button" class="mobile-menu-toggle" @click="mobileMenuOpen = !mobileMenuOpen" aria-label="القائمة">
            <v-icon>{{ mobileMenuOpen ? 'mdi-close' : 'mdi-menu' }}</v-icon>
          </button>
        </div>
      </div>

      <transition name="mobile-menu-fade">
        <div v-if="mobileMenuOpen" class="mobile-nav-panel">
          <nav class="landing-shell mobile-nav">
            <a v-for="item in navItems" :key="item.href" :href="item.href" @click="mobileMenuOpen = false">{{ item.label }}</a>
            <router-link :to="{ name: 'dashboard' }" class="mobile-nav__dashboard" @click.native="mobileMenuOpen = false">
              لوحة التحكم
            </router-link>
          </nav>
        </div>
      </transition>
    </header>

    <section id="home" class="hero-section">
      <div class="hero-orbit hero-orbit--large" />
      <div class="hero-orbit hero-orbit--medium" />
      <div class="hero-glow" />
      <div class="hero-grid" />
      <div class="hero-top-shade" />

      <div class="landing-shell hero-section__inner">
        <div class="hero-copy">
          <div class="hero-logos">
            <img src="/شعار-الجمعية.png" alt="شعار الجمعية" class="hero-logo hero-logo--association">
            <img src="/اللوقو-شفاف.png" alt="شعار برنامج رخصة ممارس" class="hero-logo">
          </div>
          <div class="hero-divider" />
          <h1 class="hero-title">برنامج رخصة ممارس</h1>
          <p class="hero-text">
            برنامج تأهيلي يُعنى بإعداد معلمي ومعلمات القرآن عبر أربع مجالات رئيسة
            (الشرعي، التعليمي، التربوي، المهاري)، بهدف تأهيلهم لقيادة الحلقة القرآنية بكفاءة وفاعلية.
          </p>
          <div class="hero-actions">
            <a href="#about" class="hero-outline-btn">
              تعرّف على البرنامج
              <v-icon small>mdi-arrow-left</v-icon>
            </a>
          </div>
        </div>
      </div>

      <div class="hero-bottom-fade" />
    </section>

    <main>
      <section id="about" class="content-section content-section--soft">
        <div class="landing-shell narrow-shell about-shell">
          <div class="section-pill section-pill--center">
            <span class="section-pill__dot" />
            لمحة عن البرنامج
          </div>
          <h2 class="section-heading">برنامج <span>رخصة ممارس</span></h2>
          <p class="section-lead">
            برنامج تأهيلي يُعنى بإعداد معلمي ومعلمات القرآن عبر أربع مجالات رئيسة
            (الشرعي، التعليمي، التربوي، المهاري)، بهدف تأهيلهم لقيادة الحلقة القرآنية بكفاءة وفاعلية.
          </p>
          <p class="section-copy section-copy--center">
            يتضمن البرنامج لقاءات تدريبية حضورية ومهام أدائية إضافة إلى عرض القرآن، بما يعزز كفاءة المعلم والمعلمة في تعليم القرآن.
          </p>

          <div class="goals-panel">
            <h3 class="sub-heading">أهداف <span>البرنامج</span></h3>
            <ul class="goals-grid">
              <li v-for="goal in goals" :key="goal" class="goal-card">
                <p>{{ goal }}</p>
              </li>
            </ul>
          </div>
        </div>
      </section>

      <section class="content-section content-section--soft stats-section">
        <div class="landing-shell landing-shell--wide section-layer">
          <div class="stats-heading">
            <div class="section-pill section-pill--soft">
              <span class="section-pill__dot" />
              نظرة سريعة
            </div>
            <h2 class="section-heading">مؤشرات <span>البرنامج</span></h2>
            <div class="stats-heading__line" />
          </div>

          <div class="indicators-grid">
            <article v-for="indicator in programIndicators" :key="indicator.key" class="indicator-card">
              <div class="indicator-ring" :class="{ 'indicator-ring--complete': indicator.progress >= 100, 'indicator-ring--empty': indicator.progress <= 0 }" :style="indicatorStyle(indicator.progress)">
                <svg viewBox="0 0 200 200" class="indicator-ring__svg" aria-hidden="true">
                  <defs>
                    <linearGradient :id="`indicator-gradient-${indicator.key}`" x1="0%" y1="0%" x2="100%" y2="100%">
                      <stop offset="0%" stop-color="#2a94b2" />
                      <stop offset="55%" stop-color="#1b7692" />
                      <stop offset="100%" stop-color="#0d5a73" />
                    </linearGradient>
                  </defs>
                  <circle class="indicator-ring__track" cx="100" cy="100" r="78" />
                  <circle class="indicator-ring__progress" :style="{ stroke: `url(#indicator-gradient-${indicator.key})` }" cx="100" cy="100" r="78" />
                </svg>
                <div class="indicator-ring__inner">{{ indicator.display }}</div>
              </div>
              <div class="indicator-card__label">{{ indicator.label }}</div>
            </article>
          </div>
        </div>
      </section>

      <section id="competencies" class="content-section content-section--pattern content-section--decorated">
        <div class="decor-blob decor-blob--top-right" />
        <div class="decor-blob decor-blob--bottom-left" />

        <div class="landing-shell section-layer">
          <div class="section-ribbon section-ribbon--dark">
            <h2>مجالات وكفايات البرنامج</h2>
          </div>

          <div class="domains-grid">
            <article v-for="domain in domains" :key="domain.title" class="domain-card">
              <div class="domain-card__header">
                <div class="domain-card__title-wrap">
                  <span class="domain-card__bar" />
                  <h3>{{ domain.title }}</h3>
                </div>
                <div class="domain-card__icon">
                  <v-icon>{{ domain.icon }}</v-icon>
                </div>
              </div>
              <ul>
                <li v-for="(item, index) in domain.items" :key="item">
                  <span class="domain-card__index">{{ String(index + 1).padStart(2, '0') }}</span>
                  <span>{{ item }}</span>
                </li>
              </ul>
            </article>
          </div>
        </div>
      </section>

      <section id="includes" class="content-section content-section--soft content-section--rings">
        <div class="rings-layer">
          <div class="rings-layer__ring rings-layer__ring--outer" />
          <div class="rings-layer__ring rings-layer__ring--inner" />
        </div>

        <div class="landing-shell section-layer">
          <div class="section-ribbon">
            <h2>ماذا يتضمن البرنامج؟</h2>
          </div>

          <div class="includes-grid">
            <article v-for="item in includesItems" :key="item.num" class="include-card">
              <div class="include-card__badge">{{ item.num }}</div>
              <h3>{{ item.title }}</h3>
              <div class="include-card__line" />
            </article>
          </div>
        </div>
      </section>

      <section id="requirements" class="content-section content-section--pattern content-section--decorated">
        <div class="decor-blob decor-blob--top-left" />
        <div class="decor-blob decor-blob--bottom-right" />

        <div class="landing-shell section-layer">
          <div class="section-ribbon section-ribbon--dark">
            <h2>متطلبات الحصول على الرخصة</h2>
          </div>

          <div class="requirements-list">
            <article v-for="item in requirements" :key="item.text" class="requirement-row">
              <div class="requirement-row__icon"><v-icon>{{ item.icon }}</v-icon></div>
              <p>{{ item.text }}</p>
            </article>
          </div>

          <div class="recitation-panel">
            <div class="recitation-panel__heading">
              <span class="recitation-panel__bar" />
              <h3>إتمام عرض القرآن وفق الآتي:</h3>
            </div>
            <div class="recitation-grid recitation-grid--split">
              <article v-for="item in recitation" :key="item.tag" class="recitation-card">
                <span class="recitation-card__tag">{{ item.tag }}</span>
                <div class="recitation-card__body">
                  <div class="recitation-card__icon recitation-card__icon--light"><v-icon>{{ item.icon }}</v-icon></div>
                  <div>{{ item.text }}</div>
                </div>
              </article>
            </div>
          </div>
        </div>
      </section>

      <section id="duration" class="content-section content-section--soft content-section--decorated">
        <div class="decor-blob decor-blob--top-right" />

        <div class="landing-shell narrow-shell section-layer">
          <div class="section-ribbon">
            <h2>مدة البرنامج وآلية التنفيذ</h2>
          </div>

          <div class="duration-quick-grid">
            <article v-for="item in durationQuickInfo" :key="item.label" class="duration-quick-card">
              <span class="duration-quick-card__tag">{{ item.label }}</span>
              <div class="duration-quick-card__body">
                <div class="duration-quick-card__value">{{ item.value }}</div>
              </div>
            </article>
          </div>

          <div class="duration-text-card">
            <p>
              مدة البرنامج ستة أسابيع، بواقع دورتين تدريبيتين أسبوعيًا، يتخللها تنفيذ مهام أدائية واختبارات قبلية وبعدية، إضافة إلى عرض القرآن واختبار نهائي.
            </p>
            <p>
              يُنفّذ البرنامج حضوريًا، وفق الجدول التدريبي المعتمد لكل من المعلمين والمعلمات.
            </p>
          </div>

          <div class="start-dates-section">
            <div class="start-dates-heading">
              <span />
              <h3>بداية البرنامج</h3>
              <span />
            </div>
            <div class="start-dates-list">
              <article v-for="date in startDates" :key="date.tag" class="start-date-card">
                <span class="start-date-card__tag">{{ date.tag }}</span>
                <div class="start-date-card__body">
                  <div class="start-date-card__icon start-date-card__icon--light"><v-icon>mdi-calendar-month</v-icon></div>
                  <div>{{ date.text }}</div>
                </div>
              </article>
            </div>
          </div>
        </div>
      </section>
    </main>

    <footer class="landing-footer">
      <div class="landing-shell landing-footer__grid">
        <div>
          <div class="footer-brand">
            <img src="/اللوقو-شفاف.png" alt="شعار برنامج رخصة ممارس" class="footer-brand__logo">
            <div class="footer-brand__title">برنامج رخصة ممارس</div>
          </div>
          <p class="footer-text">
            برنامج تأهيلي يُعنى بإعداد معلمي ومعلمات القرآن عبر أربع مجالات رئيسة (الشرعي، التعليمي، التربوي، المهاري)، بهدف تأهيلهم لقيادة الحلقة القرآنية بكفاءة وفاعلية.
          </p>
        </div>

        <div>
          <h4>روابط سريعة</h4>
          <ul class="footer-links">
            <li v-for="item in navItems" :key="item.href"><a :href="item.href">{{ item.label }}</a></li>
          </ul>
        </div>

        <div>
          <h4>تواصل معنا</h4>
          <ul class="footer-links footer-links--contact">
            <li><v-icon small>mdi-map-marker-outline</v-icon><span>القصيم، المملكة العربية السعودية</span></li>
            <li><v-icon small>mdi-phone-outline</v-icon><span dir="ltr">+966 50 000 0000</span></li>
          </ul>
        </div>

        <div>
          <h4>الأنظمة والسياسات</h4>
          <ul class="footer-links">
            <li><a href="#">سياسة الخصوصية</a></li>
            <li><a href="#">الشروط والأحكام</a></li>
          </ul>
        </div>
      </div>

      <div class="landing-shell landing-footer__bottom">
        <div>© {{ currentYear }} برنامج رخصة ممارس. جميع الحقوق محفوظة.</div>
        <div class="landing-footer__developed">تم التطوير بواسطة</div>
      </div>
    </footer>

    <transition name="mobile-menu-fade">
      <div v-if="loginDialogOpen" class="login-modal" @click.self="closeLoginDialog">
        <section class="login-modal__panel">
          <div class="login-modal__brand">
            <img src="/شعار-الجمعية.png" alt="شعار الجمعية" class="login-modal__logo">
            <img src="/اللوقو-شفاف.png" alt="شعار البرنامج" class="login-modal__logo login-modal__logo--program">
          </div>

          <div class="login-modal__copy">
            <h3>تسجيل الدخول</h3>
          </div>

          <v-alert v-if="authError" type="error" dense text class="login-modal__alert">
            {{ authError }}
          </v-alert>

          <v-form class="login-modal__form" @submit.prevent="submitLoginDialog">
            <v-text-field
              v-model.trim="loginForm.loginCode"
              class="login-modal__field"
              label="رقم الدخول"
              outlined
              dense
              autocomplete="username"
            />
            <v-text-field
              v-model="loginForm.password"
              class="login-modal__field"
              :type="showLoginPassword ? 'text' : 'password'"
              label="كلمة المرور"
              outlined
              dense
              autocomplete="current-password"
              :append-icon="showLoginPassword ? 'mdi-eye-off-outline' : 'mdi-eye-outline'"
              @click:append="showLoginPassword = !showLoginPassword"
            />
            <v-btn type="submit" color="primary" large block class="login-modal__submit" :loading="authLoading">
              دخول
            </v-btn>
          </v-form>
        </section>
      </div>
    </transition>

    <transition name="mobile-menu-fade">
      <div v-if="profileDialogOpen && currentUser" class="login-modal" @click.self="closeProfileDialog">
        <section class="profile-modal__panel">
          <div class="profile-modal__card">
            <div class="profile-modal__label">الاسم</div>
            <div class="profile-modal__value">{{ profileName }}</div>
          </div>

          <div class="profile-modal__card">
            <div class="profile-modal__label">نوع الحساب</div>
            <div class="profile-modal__value">{{ accountRoleLabel }}</div>
          </div>

          <div class="profile-modal__card">
            <div class="profile-modal__label">رقم الدخول</div>
            <div class="profile-modal__value">{{ currentUser.loginCode }}</div>
          </div>
        </section>
      </div>
    </transition>
  </div>
</template>

<script>
import { mapActions, mapGetters, mapState } from 'vuex';

const uniqueSubmittedLoginIds = (submissions, assessmentType) => {
  const ids = new Set(
    (submissions || [])
      .filter((submission) => submission.assessmentType === assessmentType)
      .map((submission) => submission.loginId)
      .filter(Boolean),
  );

  return ids.size;
};

export default {
  name: 'HomeView',
  data() {
    return {
      scrolled: false,
      mobileMenuOpen: false,
      accountMenuOpen: false,
      profileDialogOpen: false,
      loginDialogOpen: false,
      showLoginPassword: false,
      loginRedirectPath: '',
      loginForm: {
        loginCode: '',
        password: '',
      },
      navItems: [
        { href: '#home', label: 'الرئيسية' },
        { href: '#about', label: 'عن البرنامج' },
        { href: '#competencies', label: 'مجالات وكفايات البرنامج' },
        { href: '#requirements', label: 'المتطلبات' },
      ],
      goals: [
        'التعرّف على أهمية العلم الشرعي وأهم مسائل العقيدة والطهارة والصلاة',
        'إتقان أساسيات تعليم القرآن الكريم ومبادئ علم التجويد',
        'توظيف الأساليب التربوية المناسبة في التعامل مع الطلاب',
        'استحضار أهمية الرسالة التعليمية والالتزام بها',
        'تطبيق مهارات التواصل والتخطيط في البيئة التعليمية',
        'إدارة الحلقة القرآنية وتنظيمها بكفاءة',
      ],
      domains: [
        {
          title: 'كفايات المجال الشرعي',
          icon: 'mdi-book-open-page-variant',
          items: [
            'أهمية العلم الشرعي وأثره في حياة المعلم/ة',
            'أهم مسائل التوحيد والإيمان',
            'أهم مسائل الطهارة',
            'الأحكام العامة للصلاة',
          ],
        },
        {
          title: 'كفايات المجال التعليمي',
          icon: 'mdi-school-outline',
          items: [
            'مبادئ أحكام التجويد نظريًا وتطبيقيًا',
            'استراتيجيات تعليم القرآن الكريم',
            'مباحث وآداب قرآنية',
          ],
        },
        {
          title: 'كفايات المجال التربوي',
          icon: 'mdi-hand-heart-outline',
          items: [
            'مدخل في التربية وأهميتها وخصائصها',
            'خصائص المراحل العمرية واحتياجاتها',
            'الأساليب التربوية',
            'بناء القيم وتعزيز السلوك',
            'الصحة النفسية في البيئة التعليمية',
          ],
        },
        {
          title: 'كفايات المجال المهاري',
          icon: 'mdi-star-four-points-outline',
          items: [
            'مهارات التواصل الفعال',
            'إدارة الحلقة القرآنية',
            'تكامل شخصية المعلم',
            'مهارات التخطيط',
            'التعامل مع النظام التقني (ناظم)',
            'الدور الاستراتيجي للمعلم والمعلمة',
          ],
        },
      ],
      includesItems: [
        { num: '01', title: 'لقاءات تدريبية حضورية', icon: 'mdi-school' },
        { num: '02', title: 'مهام أدائية تطبيقية', icon: 'mdi-clipboard-check-outline' },
        { num: '03', title: 'عرض القرآن', icon: 'mdi-book-open-blank-variant' },
        { num: '04', title: 'اختبارات قبلية وبعدية', icon: 'mdi-file-document-check-outline' },
        { num: '05', title: 'اختبار نهائي', icon: 'mdi-trophy-outline' },
      ],
      requirements: [
        { text: 'حضور ما لا يقل عن (10) لقاءات من اللقاءات التدريبية', icon: 'mdi-calendar-check-outline' },
        { text: 'تنفيذ (80%) من المهام الأدائية', icon: 'mdi-clipboard-check-multiple-outline' },
        { text: 'اجتياز الاختبار النهائي بنسبة لا تقل عن (70%)', icon: 'mdi-text-box-check-outline' },
        { text: 'الالتزام بآداب وأخلاقيات تعليم القرآن الكريم', icon: 'mdi-heart-outline' },
      ],
      recitation: [
        { tag: 'الرجال', text: 'المعلمون: عرض كامل القرآن', icon: 'mdi-book-open-page-variant-outline' },
        { tag: 'النساء', text: 'المعلمات: عرض (15) جزءًا', icon: 'mdi-book-open-page-variant-outline' },
      ],
      durationQuickInfo: [
        { label: 'المدة', value: 'ستة أسابيع', icon: 'mdi-clock-outline' },
        { label: 'التكرار', value: 'دورتان أسبوعيًا', icon: 'mdi-calendar-week' },
        { label: 'آلية التنفيذ', value: 'حضوريًا', icon: 'mdi-map-marker-outline' },
      ],
      startDates: [
        { tag: 'الرجال', text: 'يوم الإثنين 18 / 10 / 1447هـ' },
        { tag: 'النساء', text: 'يوم السبت 23 / 10 / 1447هـ' },
      ],
    };
  },
  computed: {
    ...mapState(['dashboardSnapshot', 'authError', 'authLoading', 'currentUser']),
    ...mapGetters(['isAuthenticated']),
    currentYear() {
      return new Date().getFullYear();
    },
    profileName() {
      return this.currentUser?.name || this.currentUser?.full_name || 'الحساب';
    },
    accountRoleLabel() {
      const labels = {
        admin: 'مدير عام',
        male_manager: 'مشرف',
        female_manager: 'مشرفة',
        reciter: 'مقرئ',
        student: 'طالب',
        trainee: 'معلم',
      };

      return labels[this.currentUser?.role] || 'مستخدم';
    },
    programIndicators() {
      const snapshot = this.dashboardSnapshot || {};
      const students = snapshot.students || [];
      const submissions = snapshot.submissions || [];
      const attendance = snapshot.attendance || [];
      const totalStudents = students.length || 0;
      const completedPartsCount = students.reduce((sum, student) => sum + ((student.completedParts || []).length), 0);
      const attendanceRate = totalStudents
        ? (new Set((attendance || []).map((record) => record.loginId).filter(Boolean)).size / totalStudents) * 100
        : 0;
      const preRate = totalStudents ? (uniqueSubmittedLoginIds(submissions, 'pre') / totalStudents) * 100 : 0;
      const postRate = totalStudents ? (uniqueSubmittedLoginIds(submissions, 'post') / totalStudents) * 100 : 0;
      const tasksRate = totalStudents ? (uniqueSubmittedLoginIds(submissions, 'tasks') / totalStudents) * 100 : 0;
      const completed30Count = students.filter((student) => student.isCertified || (student.completedParts || []).length >= 30).length;

      return [
        { key: 'memorization', label: 'مجموع الأجزاء المقروءة', display: String(completedPartsCount), progress: 100 },
        { key: 'attendance', label: 'الحضور', display: `${Math.round(attendanceRate)}%`, progress: attendanceRate },
        { key: 'pre', label: 'الاختبارات القبلية', display: `${Math.round(preRate)}%`, progress: preRate },
        { key: 'post', label: 'الاختبارات البعدية', display: `${Math.round(postRate)}%`, progress: postRate },
        { key: 'tasks', label: 'المهام الأدائية', display: `${Math.round(tasksRate)}%`, progress: tasksRate },
        { key: 'completed30', label: 'الطلاب الذين أنهوا 30 جزءًا', display: String(completed30Count), progress: 100 },
      ];
    },
  },
  watch: {
    '$route.query.login': {
      immediate: true,
      handler() {
        this.syncLoginDialogFromRoute();
      },
    },
  },
  created() {
    if (this.isAuthenticated) {
      this.loadDashboardSnapshot();
    }
  },
  mounted() {
    this.handleScroll();
    window.addEventListener('scroll', this.handleScroll, { passive: true });
    window.addEventListener('resize', this.handleResize, { passive: true });
    window.addEventListener('click', this.handleWindowClick);
  },
  beforeDestroy() {
    window.removeEventListener('scroll', this.handleScroll);
    window.removeEventListener('resize', this.handleResize);
    window.removeEventListener('click', this.handleWindowClick);
  },
  methods: {
    ...mapActions(['loadDashboardSnapshot', 'login', 'logout']),
    handleScroll() {
      this.scrolled = window.scrollY > 20;
    },
    handleWindowClick() {
      this.accountMenuOpen = false;
    },
    handleResize() {
      if (window.innerWidth > 1100) {
        this.mobileMenuOpen = false;
      }
    },
    handleAccountClick() {
      if (this.isAuthenticated) {
        this.accountMenuOpen = !this.accountMenuOpen;
        return;
      }

      this.openLoginDialog(this.$route.query.redirect || '');
    },
    openProfileDialog() {
      this.accountMenuOpen = false;
      this.profileDialogOpen = true;
    },
    closeProfileDialog() {
      this.profileDialogOpen = false;
    },
    goToDashboard() {
      this.accountMenuOpen = false;
      this.profileDialogOpen = false;
      this.$router.push({ name: 'dashboard' });
    },
    async submitLogout() {
      this.accountMenuOpen = false;
      this.profileDialogOpen = false;
      await this.logout();
      this.$router.replace({ name: 'home' }).catch(() => {});
    },
    openLoginDialog(redirectPath = '') {
      this.loginRedirectPath = redirectPath || this.$route.query.redirect || '';
      this.loginDialogOpen = true;

      const query = {
        ...this.$route.query,
        login: '1',
      };

      if (this.loginRedirectPath) {
        query.redirect = this.loginRedirectPath;
      }

      this.$router.replace({ name: 'home', query, hash: this.$route.hash }).catch(() => {});
    },
    closeLoginDialog() {
      this.loginDialogOpen = false;
      this.showLoginPassword = false;

      const query = { ...this.$route.query };
      delete query.login;
      delete query.redirect;

      this.$router.replace({ name: 'home', query, hash: this.$route.hash }).catch(() => {});
    },
    syncLoginDialogFromRoute() {
      if (this.isAuthenticated) {
        this.loginDialogOpen = false;
        this.accountMenuOpen = false;
        return;
      }

      if (this.$route.query.login === '1') {
        this.loginDialogOpen = true;
        this.loginRedirectPath = this.$route.query.redirect || '';
      } else {
        this.loginDialogOpen = false;
      }
    },
    async submitLoginDialog() {
      if (!this.loginForm.loginCode || !this.loginForm.password) {
        return;
      }

      try {
        await this.login(this.loginForm);
        this.accountMenuOpen = false;
        this.closeLoginDialog();
        this.$router.replace({ name: 'home' });
      } catch {
        // Error text is already handled by the store.
      }
    },
    indicatorStyle(progress) {
      const normalized = Math.max(0, Math.min(100, Math.round(progress || 0)));
      const radius = 78;
      const circumference = 2 * Math.PI * radius;
      const filled = normalized === 100 ? circumference : (circumference * normalized) / 100;

      return {
        '--indicator-dasharray': `${filled} ${circumference}`,
      };
    },
  },
};
</script>

<style scoped>
.landing-page {
  direction: rtl;
  color: #08384a;
  background: linear-gradient(180deg, #f7fcfb 0%, #eef8f7 34%, #f8fcfc 68%, #ffffff 100%);
  font-family: 'Tajawal', 'Segoe UI', Tahoma, Arial, sans-serif;
}

.landing-shell {
  width: min(1180px, calc(100% - 32px));
  margin: 0 auto;
}

.landing-shell--wide {
  width: min(1560px, calc(100% - 32px));
}

.narrow-shell {
  width: min(960px, calc(100% - 32px));
}

.landing-header {
  position: fixed;
  top: 0;
  right: 0;
  left: 0;
  z-index: 30;
  transition: 0.35s ease;
}

.landing-header--scrolled {
  background: rgba(255, 255, 255, 0.86);
  backdrop-filter: blur(20px);
  border-bottom: 1px solid rgba(206, 226, 230, 0.9);
  box-shadow: 0 12px 34px -24px rgba(8, 65, 89, 0.32);
}

.landing-header__inner {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  min-height: 94px;
}

.brand-mark {
  display: inline-flex;
  align-items: center;
  gap: 18px;
  margin-inline-end: 28px;
  text-decoration: none;
  flex-shrink: 0;
  position: relative;
  z-index: 2;
}

.brand-mark__logos {
  display: flex;
  align-items: center;
  gap: 14px;
}

.site-logo {
  width: auto;
  height: 44px;
  object-fit: contain;
  transition: 0.35s ease;
  filter: drop-shadow(0 8px 18px rgba(8, 65, 89, 0.2));
}

.site-logo--top {
  filter: brightness(0) invert(1) drop-shadow(0 8px 18px rgba(0, 0, 0, 0.22));
}

.site-logo--scrolled,
.footer-brand__logo {
  filter: brightness(0) saturate(100%) invert(31%) sepia(53%) saturate(1050%) hue-rotate(154deg) brightness(91%) contrast(94%) drop-shadow(0 8px 18px rgba(8, 65, 89, 0.12));
}

.brand-mark__text {
  text-align: right;
  color: #063041;
  line-height: 1.2;
  white-space: nowrap;
}

.brand-mark__text--light {
  color: #fff;
}

.brand-mark__title {
  font-size: 0.98rem;
  font-weight: 900;
}

.landing-nav {
  display: none;
  align-items: center;
  justify-content: center;
  gap: 12px;
  padding: 0 18px;
  text-align: center;
}

.landing-nav a {
  color: #fff;
  text-decoration: none;
  padding: 12px 20px;
  border-radius: 999px;
  font-size: 1.08rem;
  font-weight: 800;
  transition: 0.24s ease;
}

.landing-header--scrolled .landing-nav a {
  color: #063041;
}

.landing-nav a:hover {
  background: rgba(255, 255, 255, 0.12);
}

.landing-header--scrolled .landing-nav a:hover {
  background: rgba(6, 48, 65, 0.1);
  color: #063041;
}

.landing-header__actions {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-shrink: 0;
  position: relative;
  z-index: 2;
}

.account-menu {
  position: relative;
}

.account-menu__panel {
  position: absolute;
  top: calc(100% + 12px);
  left: 50%;
  transform: translateX(-50%);
  width: 228px;
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  padding: 18px 22px 20px;
  border-radius: 24px;
  background: #fff;
  border: 1px solid rgba(211, 227, 233, 0.9);
  box-shadow: 0 22px 40px -28px rgba(8, 65, 89, 0.34);
  text-align: left;
}

.account-menu__name {
  width: 100%;
  color: #08384a;
  font-size: 0.98rem;
  font-weight: 900;
  line-height: 1.5;
  text-align: left;
  padding-bottom: 14px;
}

.account-menu__item {
  width: 100%;
  display: flex;
  justify-content: flex-start;
  align-items: center;
  padding: 10px 0;
  border: 0;
  background: transparent;
  color: #08384a;
  font-size: 1.02rem;
  font-weight: 500;
  cursor: pointer;
  text-align: left;
}

.account-menu__item + .account-menu__item {
  margin-top: 2px;
}

.account-menu__item:hover {
  color: #0d5a73;
}

.account-menu__item--danger {
  color: #ff3b30;
  font-weight: 500;
}

.account-menu__item--danger:hover {
  color: #e3372d;
}

.header-icon-link,
.mobile-menu-toggle {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 50px;
  height: 50px;
  border-radius: 999px;
  border: 0;
  background: transparent;
  color: #fff;
  text-decoration: none;
  transition: 0.25s ease;
}

.header-icon-link .v-icon,
.mobile-menu-toggle .v-icon {
  color: inherit !important;
}

.header-icon-svg {
  width: 28px;
  height: 28px;
  display: block;
  color: inherit;
}

.header-icon-link {
  width: 50px;
  padding: 0;
  border: 0;
  background: transparent;
}

.landing-header--scrolled .header-icon-link {
}

.landing-header--scrolled .header-icon-link,
.landing-header--scrolled .mobile-menu-toggle {
  color: #063041;
}

.header-icon-link:hover,
.mobile-menu-toggle:hover {
  background: rgba(255, 255, 255, 0.12);
}

.landing-header--scrolled .header-icon-link:hover,
.landing-header--scrolled .mobile-menu-toggle:hover {
  background: rgba(6, 48, 65, 0.1);
}

.mobile-menu-toggle {
  cursor: pointer;
}

.mobile-nav-panel {
  background: rgba(255, 255, 255, 0.96);
  border-top: 1px solid rgba(206, 226, 230, 0.9);
  box-shadow: 0 20px 40px -28px rgba(8, 65, 89, 0.28);
}

.mobile-nav {
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding: 16px 0 18px;
}

.mobile-nav a,
.mobile-nav__dashboard {
  display: block;
  padding: 12px 16px;
  border-radius: 16px;
  color: #08384a;
  font-weight: 800;
  text-decoration: none;
}

.mobile-nav a:hover,
.mobile-nav__dashboard:hover {
  background: rgba(16, 118, 153, 0.08);
}

.mobile-nav__dashboard {
  color: #107699;
}

.hero-section {
  position: relative;
  min-height: 100svh;
  display: flex;
  align-items: center;
  overflow: hidden;
  background: radial-gradient(circle at 50% 35%, #1c8ca5 0%, #167190 36%, #084159 100%);
}

.hero-section__inner {
  position: relative;
  z-index: 1;
  padding: 128px 0 110px;
}

.hero-copy {
  max-width: 980px;
  margin: 0 auto;
  text-align: center;
  color: #fff;
}

.hero-logos {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 26px;
  margin-bottom: 28px;
}

.hero-logo {
  width: auto;
  height: 126px;
  object-fit: contain;
  filter: brightness(0) invert(1) drop-shadow(0 12px 24px rgba(0, 0, 0, 0.18));
}

.hero-logo--association {
  margin-top: 6px;
}

.hero-divider {
  width: 98px;
  height: 5px;
  margin: 0 auto 30px;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.72);
}

.hero-title {
  margin: 0;
  font-size: clamp(2.8rem, 7vw, 5.2rem);
  line-height: 1.15;
  font-weight: 900;
}

.hero-text {
  max-width: 820px;
  margin: 24px auto 0;
  font-size: clamp(1rem, 2vw, 1.28rem);
  line-height: 2;
  color: rgba(255, 255, 255, 0.86);
}

.hero-actions {
  display: flex;
  justify-content: center;
  margin-top: 38px;
}

.hero-outline-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  min-width: 178px;
  height: 54px;
  padding: 0 26px;
  border-radius: 999px;
  border: 1px solid rgba(255, 255, 255, 0.44);
  font-weight: 800;
  text-decoration: none;
  transition: 0.22s ease;
  color: #fff;
  background: rgba(255, 255, 255, 0.04);
}

.hero-orbit,
.hero-glow,
.hero-grid,
.hero-bottom-fade,
.hero-top-shade {
  position: absolute;
  pointer-events: none;
}

.hero-orbit {
  left: 50%;
  top: 50%;
  border-radius: 999px;
  border: 1px solid rgba(255, 255, 255, 0.14);
  transform: translate(-50%, -50%);
}

.hero-orbit--large {
  width: 34rem;
  height: 34rem;
  animation: slow-spin 28s linear infinite;
}

.hero-orbit--medium {
  width: 22rem;
  height: 22rem;
  animation: float 6s ease-in-out infinite;
}

.hero-glow {
  left: 50%;
  top: 50%;
  width: 11rem;
  height: 11rem;
  transform: translate(-50%, -50%);
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.1);
  filter: blur(48px);
  animation: soft-pulse 5s ease-in-out infinite;
}

.hero-grid {
  inset: 0;
  opacity: 0.08;
  background-image: radial-gradient(circle at 1px 1px, #fff 1px, transparent 0);
  background-size: 28px 28px;
}

.hero-top-shade {
  inset-inline: 0;
  top: 0;
  height: 160px;
  background: linear-gradient(to bottom, rgba(8, 65, 89, 0.55) 0%, transparent 100%);
}

.hero-bottom-fade {
  right: 0;
  left: 0;
  bottom: 0;
  height: 96px;
  background: linear-gradient(to top, #f3fbfb 0%, transparent 100%);
}

.content-section {
  position: relative;
  padding: 96px 0;
}

.content-section--soft {
  background:
    radial-gradient(circle at 50% -8%, rgba(33, 148, 178, 0.22) 0%, rgba(20, 104, 133, 0.12) 26%, rgba(244, 251, 252, 0.92) 56%, #ffffff 100%),
    linear-gradient(180deg, #f4fbfc 0%, #eef8f9 52%, #ffffff 100%);
}

.content-section--pattern {
  background:
    radial-gradient(circle at 50% 10%, rgba(28, 140, 165, 0.12) 0%, rgba(8, 65, 89, 0.08) 24%, rgba(245, 251, 252, 0.95) 58%, #ffffff 100%),
    linear-gradient(180deg, #f7fcfd 0%, #eef7f9 100%);
}

.content-section--decorated,
.content-section--rings {
  overflow: hidden;
}

.section-layer,
.about-shell {
  position: relative;
  z-index: 1;
}

.decor-blob {
  position: absolute;
  width: 24rem;
  height: 24rem;
  border-radius: 999px;
  filter: blur(56px);
  opacity: 0.5;
  pointer-events: none;
}

.decor-blob--top-right {
  top: -8rem;
  right: -5rem;
  background: rgba(16, 118, 153, 0.08);
}

.decor-blob--bottom-left {
  bottom: -8rem;
  left: -5rem;
  background: rgba(8, 65, 89, 0.12);
}

.decor-blob--top-left {
  top: -8rem;
  left: -5rem;
  background: rgba(16, 118, 153, 0.08);
}

.decor-blob--bottom-right {
  bottom: -8rem;
  right: -5rem;
  background: rgba(8, 65, 89, 0.12);
}

.rings-layer {
  position: absolute;
  inset: 0;
  pointer-events: none;
  opacity: 0.04;
}

.rings-layer__ring {
  position: absolute;
  top: 50%;
  left: 50%;
  border: 2px solid #107699;
  border-radius: 999px;
  transform: translate(-50%, -50%);
}

.rings-layer__ring--outer {
  width: 700px;
  height: 700px;
}

.rings-layer__ring--inner {
  width: 500px;
  height: 500px;
}

.section-pill {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 8px 16px;
  border-radius: 999px;
  background: rgba(22, 113, 144, 0.08);
  color: #167190;
  font-size: 0.9rem;
  font-weight: 800;
}

.section-pill--soft {
  background: rgba(22, 113, 144, 0.06);
}

.section-pill--center {
  display: flex;
  width: fit-content;
  margin-inline: auto;
}

.section-pill__dot {
  width: 6px;
  height: 6px;
  border-radius: 999px;
  background: #084159;
}

.section-heading,
.sub-heading {
  text-align: center;
  margin: 22px 0 0;
  font-weight: 900;
  line-height: 1.25;
}

.section-heading {
  font-size: clamp(2rem, 5vw, 3.1rem);
}

.sub-heading {
  font-size: clamp(1.6rem, 4vw, 2.3rem);
}

.section-heading span,
.sub-heading span {
  background: linear-gradient(135deg, #107699, #084159);
  -webkit-background-clip: text;
  background-clip: text;
  color: transparent;
}

.section-lead,
.section-copy--center {
  text-align: center;
  max-width: 820px;
  margin-inline: auto;
  color: #64748b;
  line-height: 1.95;
}

.section-lead {
  margin-top: 20px;
}

.section-copy--center {
  margin-top: 16px;
}

.goals-panel {
  margin-top: 44px;
  padding-top: 32px;
  border-top: 1px solid rgba(148, 163, 184, 0.22);
}

.goals-grid,
.domains-grid,
.duration-quick-grid {
  display: grid;
  gap: 18px;
}

.goals-grid {
  grid-template-columns: repeat(2, minmax(0, 1fr));
  margin-top: 26px;
  list-style: none;
  padding: 0;
}

.goal-card {
  padding: 24px;
  border-radius: 28px;
  border: 1px solid rgba(22, 113, 144, 0.14);
  background: rgba(255, 255, 255, 0.92);
  box-shadow: 0 10px 30px rgba(15, 23, 42, 0.04);
}

.goal-card p {
  margin: 0;
  color: #0d536d;
  font-size: 1rem;
  font-weight: 800;
  line-height: 2;
}

.stats-heading {
  text-align: center;
  margin-bottom: 64px;
}

.stats-heading__line {
  width: 82px;
  height: 4px;
  margin: 18px auto 0;
  border-radius: 999px;
  background: rgba(10, 76, 97, 0.55);
}

.indicators-grid {
  display: grid;
  grid-template-columns: repeat(6, minmax(0, 1fr));
  gap: 34px;
  max-width: 1560px;
  margin: 0 auto;
}

.indicator-card {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 18px;
  text-align: center;
}

.indicator-ring {
  position: relative;
  width: 186px;
  height: 186px;
  border-radius: 50%;
  display: grid;
  place-items: center;
  filter: drop-shadow(0 16px 24px rgba(149, 185, 198, 0.2));
}

.indicator-ring__svg {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  transform: rotate(-90deg);
}

.indicator-ring__track,
.indicator-ring__progress {
  fill: none;
  stroke-width: 24;
}

.indicator-ring__track {
  stroke: #d9e8f0;
}

.indicator-ring__progress {
  stroke-linecap: round;
  stroke-dasharray: var(--indicator-dasharray);
}

.indicator-ring--empty .indicator-ring__progress {
  opacity: 0;
}

.indicator-ring__inner {
  position: relative;
  z-index: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  width: 71%;
  height: 71%;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(255, 255, 255, 0.98) 0%, rgba(242, 249, 252, 0.94) 62%, rgba(231, 242, 247, 0.7) 100%);
  box-shadow: inset 0 2px 14px rgba(255, 255, 255, 0.95);
  color: #0f5670;
  font-size: 2.5rem;
  font-weight: 900;
  letter-spacing: -0.04em;
}

.indicator-card__label {
  max-width: 11rem;
  font-weight: 900;
  line-height: 1.55;
  color: #08384a;
  font-size: 0.98rem;
}

.section-ribbon {
  display: flex;
  justify-content: center;
  margin-bottom: 64px;
}

.section-ribbon h2 {
  margin: 0;
  padding: 18px 36px;
  border-radius: 0 0 28px 28px;
  background: linear-gradient(135deg, #2a94b2 0%, #167190 48%, #084159 100%);
  color: #fff;
  font-size: clamp(1.5rem, 4vw, 2.55rem);
  font-weight: 900;
  box-shadow: 0 22px 45px -28px rgba(7, 53, 72, 0.9);
}

.section-ribbon--dark h2 {
  background: linear-gradient(135deg, #2a94b2 0%, #167190 46%, #0d536d 100%);
}

.domains-grid {
  grid-template-columns: repeat(2, minmax(0, 1fr));
}

.domain-card {
  padding: 32px;
  border-radius: 28px;
  border: 1px solid rgba(148, 163, 184, 0.18);
  background: rgba(237, 248, 248, 0.65);
  box-shadow: 0 10px 26px -18px rgba(15, 23, 42, 0.28);
}

.domain-card__header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding-bottom: 20px;
  margin-bottom: 22px;
  border-bottom: 1px solid rgba(148, 163, 184, 0.2);
}

.domain-card__title-wrap {
  display: flex;
  align-items: center;
  gap: 12px;
}

.domain-card__bar {
  width: 4px;
  height: 34px;
  border-radius: 999px;
  background: #167190;
}

.domain-card h3 {
  margin: 0;
  color: #167190;
  font-size: 1.35rem;
  font-weight: 900;
}

.domain-card__icon {
  display: grid;
  place-items: center;
  width: 48px;
  height: 48px;
  border-radius: 18px;
  background: linear-gradient(135deg, #2a94b2 0%, #167190 48%, #084159 100%);
  color: #fff;
}

.domain-card ul {
  list-style: none;
  padding: 0;
  margin: 0;
  display: grid;
  gap: 14px;
}

.domain-card li {
  display: flex;
  align-items: center;
  gap: 12px;
}

.domain-card__index {
  flex: 0 0 28px;
  height: 28px;
  border-radius: 10px;
  display: grid;
  place-items: center;
  background: rgba(22, 113, 144, 0.08);
  color: #167190;
  font-size: 0.8rem;
  font-weight: 900;
}

.includes-grid {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 20px;
  max-width: 1120px;
  margin: 0 auto;
}

.include-card {
  position: relative;
  padding: 58px 22px 28px;
  border-radius: 28px;
  text-align: center;
  background: linear-gradient(180deg, rgba(255, 255, 255, 0.98) 0%, rgba(244, 250, 252, 0.96) 100%);
  border: 1px solid rgba(148, 163, 184, 0.18);
  box-shadow: 0 12px 26px -20px rgba(15, 23, 42, 0.3);
}

.include-card__badge {
  position: absolute;
  top: -18px;
  left: 50%;
  transform: translateX(-50%) rotate(6deg);
  width: 56px;
  height: 56px;
  border-radius: 20px;
  display: grid;
  place-items: center;
  background: linear-gradient(135deg, #2a94b2 0%, #167190 48%, #084159 100%);
  color: #fff;
  font-weight: 900;
  box-shadow: 0 16px 28px -18px rgba(22, 113, 144, 0.5);
}

.include-card h3 {
  margin: 0;
  min-height: 3.4rem;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1rem;
  font-weight: 900;
  line-height: 1.7;
  color: #08384a;
}

.include-card__line {
  width: 44px;
  height: 4px;
  margin: 16px auto 0;
  border-radius: 999px;
  background: rgba(10, 76, 97, 0.56);
}

.requirements-list {
  max-width: 900px;
  margin: 0 auto;
  display: grid;
  gap: 16px;
}

.requirement-row {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 16px 18px 16px 22px;
  border-radius: 28px;
  background: linear-gradient(180deg, rgba(241, 250, 252, 0.95) 0%, rgba(235, 247, 249, 0.9) 100%);
  border: 1px solid rgba(131, 181, 196, 0.22);
  box-shadow: 0 16px 34px -26px rgba(8, 65, 89, 0.34);
}

.requirement-row__icon {
  display: grid;
  place-items: center;
  width: 38px;
  height: 38px;
  border-radius: 999px;
  background: linear-gradient(135deg, #2a94b2 0%, #167190 46%, #084159 100%);
  color: #fff;
  flex: 0 0 38px;
  box-shadow: 0 14px 24px -18px rgba(8, 65, 89, 0.5);
}

.recitation-card__icon,
.duration-quick-card__icon,
.start-date-card__icon {
  display: grid;
  place-items: center;
  width: 44px;
  height: 44px;
  border-radius: 16px;
  background: transparent;
  border: 1px solid rgba(16, 118, 153, 0.28);
  color: #107699;
  flex: 0 0 44px;
}

.requirement-row p {
  margin: 0;
  flex: 1;
  font-weight: 800;
  line-height: 1.9;
  color: #0b4157;
}

.recitation-panel {
  max-width: 900px;
  margin: 56px auto 0;
}

.recitation-panel__heading {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 22px;
}

.recitation-panel__heading h3 {
  margin: 0;
  color: #107699;
  font-size: 1.18rem;
  font-weight: 900;
}

.recitation-panel__bar {
  width: 6px;
  height: 28px;
  border-radius: 999px;
  background: #084159;
}

.recitation-grid,
.start-dates-list {
  display: grid;
  gap: 16px;
}

.recitation-grid--split {
  grid-template-columns: repeat(2, minmax(0, 1fr));
}

.recitation-card,
.start-date-card,
.duration-quick-card {
  position: relative;
  padding: 26px 20px 20px;
  border-radius: 24px;
  background: linear-gradient(180deg, rgba(241, 250, 252, 0.94) 0%, rgba(234, 246, 249, 0.88) 100%);
  border: 1px solid rgba(131, 181, 196, 0.18);
}

.recitation-card__tag,
.start-date-card__tag,
.duration-quick-card__tag {
  position: absolute;
  top: -10px;
  right: 18px;
  padding: 6px 12px;
  border-radius: 999px;
  background: linear-gradient(135deg, #2a94b2 0%, #167190 48%, #084159 100%);
  color: #fff;
  font-size: 0.82rem;
  font-weight: 900;
}

.recitation-card__body,
.start-date-card__body,
.duration-quick-card__body,
.duration-quick-card {
  display: flex;
  align-items: center;
  gap: 0;
}

.recitation-card__icon,
.duration-quick-card__icon,
.start-date-card__icon,
.recitation-card__icon--light,
.start-date-card__icon--light {
  display: none;
}

.duration-text-card {
  border-radius: 24px;
  background: linear-gradient(180deg, rgba(255, 255, 255, 0.98) 0%, rgba(241, 249, 251, 0.94) 100%);
  border: 1px solid rgba(131, 181, 196, 0.18);
  box-shadow: 0 14px 28px -22px rgba(8, 65, 89, 0.28);
}

.duration-quick-card__label {
  color: #64748b;
  font-size: 0.82rem;
}

.duration-quick-card__value {
  width: 100%;
  font-weight: 900;
  font-size: 1.18rem;
}

.duration-quick-card__body {
  min-height: 48px;
  justify-content: flex-end;
}

.duration-text-card {
  margin-top: 22px;
  padding: 26px;
  line-height: 2;
}

.duration-text-card p {
  margin: 0;
}

.duration-text-card p + p {
  margin-top: 12px;
}

.start-dates-section {
  margin-top: 36px;
}

.start-dates-heading {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
  margin-bottom: 24px;
}

.start-dates-heading span {
  flex: 1;
  height: 1px;
  background: rgba(148, 163, 184, 0.28);
}

.start-dates-heading h3 {
  margin: 0;
  color: #107699;
  font-size: 1.18rem;
  font-weight: 900;
}

.landing-footer {
  border-top: 1px solid rgba(148, 163, 184, 0.18);
  background: #fff;
  padding: 72px 0 24px;
}

.landing-footer__grid {
  display: grid;
  grid-template-columns: 1.2fr 1fr 1fr 1fr;
  gap: 28px;
}

.footer-brand {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 16px;
}

.footer-brand__logo {
  width: auto;
  height: 48px;
  object-fit: contain;
}

.footer-brand__title,
.landing-footer h4 {
  font-weight: 900;
}

.footer-text,
.footer-links {
  color: #64748b;
  line-height: 1.9;
}

.footer-links {
  list-style: none;
  padding: 0;
  margin: 0;
}

.footer-links li + li {
  margin-top: 8px;
}

.footer-links--contact li {
  display: flex;
  align-items: center;
  gap: 10px;
}

.footer-links a {
  color: inherit;
  text-decoration: none;
}

.landing-footer__bottom {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  margin-top: 34px;
  padding-top: 18px;
  border-top: 1px solid rgba(148, 163, 184, 0.18);
  color: #64748b;
  font-size: 0.82rem;
}

.landing-footer__developed {
  position: absolute;
  left: 50%;
  transform: translateX(-50%);
}

.login-modal {
  position: fixed;
  inset: 0;
  z-index: 60;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
  background: rgba(6, 48, 65, 0.42);
  backdrop-filter: blur(10px);
}

.login-modal__panel {
  position: relative;
  width: min(460px, 100%);
  padding: 30px 26px;
  border-radius: 30px;
  background: rgba(255, 255, 255, 0.96);
  box-shadow: 0 28px 56px -34px rgba(1, 27, 37, 0.55);
}

.login-modal__brand {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 14px;
  margin-bottom: 18px;
}

.login-modal__logo {
  height: 58px;
  width: auto;
  object-fit: contain;
}

.login-modal__logo--program {
  filter: brightness(0) saturate(100%) invert(31%) sepia(53%) saturate(1050%) hue-rotate(154deg) brightness(91%) contrast(94%);
}

.login-modal__copy {
  text-align: center;
  color: #063041;
}

.login-modal__copy h3 {
  margin: 0 0 6px;
  font-size: 2.2rem;
  font-weight: 900;
}

.login-modal__alert {
  margin-top: 18px;
}

.login-modal__form {
  margin-top: 20px;
}

.login-modal__field {
  margin-bottom: 10px;
}

.login-modal__field::v-deep .v-input__slot {
  min-height: 56px !important;
  border-radius: 22px !important;
  background: #fff !important;
}

.login-modal__field::v-deep fieldset {
  border-color: rgba(42, 148, 178, 0.28) !important;
  border-width: 1.5px !important;
}

.login-modal__field::v-deep .v-label,
.login-modal__field::v-deep input,
.login-modal__field::v-deep .v-input__append-inner .v-icon {
  color: #0f5670 !important;
}

.login-modal__field::v-deep .v-text-field--outlined.v-input--is-focused fieldset {
  border-color: #1b7692 !important;
  box-shadow: 0 0 0 3px rgba(42, 148, 178, 0.12);
}

.login-modal__submit {
  margin-top: 8px;
  height: 50px !important;
  border-radius: 20px;
  background: linear-gradient(135deg, #2a94b2 0%, #1b7692 52%, #0d5a73 100%) !important;
  color: #fff !important;
  box-shadow: 0 16px 28px -18px rgba(8, 65, 89, 0.55);
  font-weight: 800;
  font-size: 1.22rem !important;
}

.profile-modal__panel {
  width: min(560px, 100%);
  padding: 38px 40px 34px;
  border-radius: 38px;
  background: rgba(255, 255, 255, 0.98);
  box-shadow: 0 28px 56px -34px rgba(1, 27, 37, 0.55);
}

.profile-modal__card {
  margin-top: 18px;
  padding: 8px 4px;
}

.profile-modal__label {
  color: #6b8795;
  font-size: 1rem;
  font-weight: 700;
}

.profile-modal__value {
  margin-top: 10px;
  color: #08384a;
  font-size: 1.72rem;
  font-weight: 900;
}

@keyframes float {
  0%, 100% { transform: translate(-50%, -50%) translateY(0); }
  50% { transform: translate(-50%, -50%) translateY(-12px); }
}

@keyframes slow-spin {
  from { transform: translate(-50%, -50%) rotate(0deg); }
  to { transform: translate(-50%, -50%) rotate(360deg); }
}

@keyframes soft-pulse {
  0%, 100% { opacity: 0.42; }
  50% { opacity: 0.9; }
}

.mobile-menu-fade-enter-active,
.mobile-menu-fade-leave-active {
  transition: opacity 0.22s ease, transform 0.22s ease;
}

.mobile-menu-fade-enter,
.mobile-menu-fade-leave-to {
  opacity: 0;
  transform: translateY(-8px);
}

@media (max-width: 1400px) {
  .indicators-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}

@media (max-width: 1100px) {
  .includes-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }

  .landing-footer__grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (min-width: 1101px) {
  .landing-header__inner {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr);
    align-items: center;
    padding-inline: 56px;
  }

  .brand-mark {
    justify-self: end;
  }

  .landing-nav {
    display: flex;
    position: static;
    justify-self: center;
    transform: none;
    max-width: 100%;
  }

  .landing-header__actions {
    position: absolute;
    top: 50%;
    left: 8px;
    transform: translateY(-50%);
    justify-self: auto;
  }

  .mobile-menu-toggle,
  .mobile-nav-panel {
    display: none;
  }
}

@media (max-width: 860px) {
  .goals-grid,
  .domains-grid,
  .duration-quick-grid,
  .includes-grid,
  .recitation-grid--split,
  .landing-footer__grid,
  .indicators-grid {
    grid-template-columns: 1fr 1fr;
  }

  .landing-header__inner,
  .landing-footer__bottom {
    flex-direction: column;
  }

  .landing-footer__developed {
    position: static;
    transform: none;
  }
}

@media (max-width: 640px) {
  .landing-shell,
  .narrow-shell {
    width: min(100% - 24px, 100%);
  }

  .landing-shell--wide {
    width: min(100% - 24px, 100%);
  }

  .hero-section__inner {
    padding: 132px 0 90px;
  }

  .hero-logos,
  .hero-actions {
    flex-direction: column;
  }

  .hero-logo {
    height: 102px;
  }

  .goals-grid,
  .domains-grid,
  .duration-quick-grid,
  .includes-grid,
  .recitation-grid--split,
  .landing-footer__grid,
  .indicators-grid {
    grid-template-columns: 1fr;
  }

  .requirement-row {
    align-items: flex-start;
    flex-wrap: wrap;
  }

  .brand-mark__title {
    font-size: 0.92rem;
  }

  .site-logo {
    height: 36px;
  }

  .section-ribbon h2 {
    padding-inline: 24px;
  }

  .indicator-ring {
    width: 182px;
    height: 182px;
  }

  .indicator-ring__inner {
    font-size: 2.2rem;
  }

  .login-modal__panel {
    padding: 26px 18px;
  }

  .account-menu__panel {
    left: 50%;
    transform: translateX(-50%);
    width: min(228px, calc(100vw - 32px));
    padding: 16px 18px 18px;
  }

  .profile-modal__panel {
    padding: 24px 18px;
    border-radius: 28px;
  }

  .profile-modal__value {
    font-size: 1.4rem;
  }
}
</style>
