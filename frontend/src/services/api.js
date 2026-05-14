import axios from 'axios';

const AUTH_TOKEN_STORAGE_KEY = 'momars.authToken';

const readStoredToken = () => {
  if (typeof window === 'undefined') {
    return '';
  }

  return window.localStorage.getItem(AUTH_TOKEN_STORAGE_KEY) || '';
};

const apiClient = axios.create({
  baseURL: process.env.VUE_APP_API_BASE_URL || 'http://localhost:8000/api',
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
});

const initialToken = readStoredToken();

if (initialToken) {
  apiClient.defaults.headers.common.Authorization = `Bearer ${initialToken}`;
}

export default apiClient;

export const getStoredAuthToken = () => readStoredToken();

export const setAuthToken = (token) => {
  if (typeof window !== 'undefined') {
    if (token) {
      window.localStorage.setItem(AUTH_TOKEN_STORAGE_KEY, token);
    } else {
      window.localStorage.removeItem(AUTH_TOKEN_STORAGE_KEY);
    }
  }

  if (token) {
    apiClient.defaults.headers.common.Authorization = `Bearer ${token}`;
  } else {
    delete apiClient.defaults.headers.common.Authorization;
  }
};

export const login = async ({ loginCode, password }) => {
  const response = await apiClient.post('/auth/login', {
    login_code: loginCode,
    password,
  });

  return response.data;
};

export const fetchCurrentUser = async () => {
  const response = await apiClient.get('/auth/user');

  return response.data;
};

export const logout = async () => {
  await apiClient.post('/auth/logout');
};

export const fetchDashboardSnapshot = async () => {
  const response = await apiClient.get('/dashboard/snapshot');

  return response.data;
};

export const saveManualAttendance = async ({ courseId, presentStudents }) => {
  await apiClient.post('/dashboard/manual-attendance', {
    courseId,
    presentStudents,
  });
};

export const submitAssessment = async ({ courseId, assessmentType, studentName, loginId, answers }) => {
  const response = await apiClient.post('/dashboard/assessment-submissions', {
    courseId,
    assessmentType,
    studentName,
    loginId,
    answers,
  });

  return response.data;
};

export const bulkImportAssessments = async ({ courseId, assessmentType, submissions }) => {
  const response = await apiClient.post('/dashboard/assessment-import', {
    courseId,
    assessmentType,
    submissions,
  });

  return response.data;
};

export const createCourse = async (payload) => {
  const response = await apiClient.post('/dashboard/courses', payload);

  return response.data;
};

export const updateCourse = async (courseId, payload) => {
  await apiClient.put(`/dashboard/courses/${courseId}`, payload);
};

export const deleteCourse = async (courseId) => {
  await apiClient.delete(`/dashboard/courses/${courseId}`);
};

export const updateCourseSortOrder = async (orderedIds) => {
  await apiClient.put('/dashboard/courses/sort-order', { orderedIds });
};

export const activateCourse = async (courseId, settings) => {
  await apiClient.post(`/dashboard/courses/${courseId}/activate`, settings || {});
};

export const deactivateAllCourses = async () => {
  await apiClient.post('/dashboard/courses/deactivate-all');
};

export const createCourseQuestion = async (courseId, payload) => {
  const response = await apiClient.post(`/dashboard/courses/${courseId}/questions`, payload);

  return response.data;
};

export const deleteCourseQuestion = async (questionId) => {
  await apiClient.delete(`/dashboard/questions/${questionId}`);
};

export const fetchDashboardAccounts = async () => {
  const response = await apiClient.get('/dashboard/accounts');

  return response.data;
};

export const createDashboardAccount = async (payload) => {
  const response = await apiClient.post('/dashboard/accounts', payload);

  return response.data;
};

export const deleteDashboardAccount = async (accountId) => {
  await apiClient.delete(`/dashboard/accounts/${accountId}`);
};

export const createSatisfactionQuestion = async (payload) => {
  const response = await apiClient.post('/dashboard/satisfaction-questions', payload);

  return response.data;
};

export const deleteSatisfactionQuestion = async (questionId) => {
  await apiClient.delete(`/dashboard/satisfaction-questions/${questionId}`);
};

export const submitSatisfactionResponses = async (responses) => {
  const response = await apiClient.post('/dashboard/satisfaction-responses', { responses });

  return response.data;
};

export const createFinalExamQuestion = async (payload) => {
  const response = await apiClient.post('/dashboard/final-exam/questions', payload);

  return response.data;
};

export const deleteFinalExamQuestion = async (questionId) => {
  await apiClient.delete(`/dashboard/final-exam/questions/${questionId}`);
};

export const updateFinalExamSetting = async (branchCode, payload) => {
  await apiClient.put(`/dashboard/final-exam/settings/${branchCode}`, payload);
};

export const updateFinalExamNotificationTemplate = async (branchCode, notificationTemplate) => {
  await apiClient.put(`/dashboard/final-exam/settings/${branchCode}/notification-template`, {
    notificationTemplate,
  });
};

export const submitFinalExam = async (payload) => {
  const response = await apiClient.post('/dashboard/final-exam/submissions', payload);

  return response.data;
};

export const copyFinalExamQuestions = async (payload) => {
  await apiClient.post('/dashboard/final-exam/questions/copy', payload);
};

export const setFinalExamManualScore = async (submissionId, score) => {
  await apiClient.put(`/dashboard/final-exam/submissions/${submissionId}/manual-score`, { score });
};

export const createStudent = async (payload) => {
  const response = await apiClient.post('/students', payload);

  return response.data;
};

export const updateStudent = async (studentId, payload) => {
  const response = await apiClient.put(`/students/${studentId}`, payload);

  return response.data;
};

export const deleteStudent = async (studentId) => {
  await apiClient.delete(`/students/${studentId}`);
};

export const saveReciter = async (payload) => {
  const response = await apiClient.post('/reciters', payload);

  return response.data;
};

export const deleteReciter = async (loginCode) => {
  await apiClient.delete(`/reciters/by-login/${encodeURIComponent(loginCode)}`);
};

export const fetchActivityLogs = async () => {
  const response = await apiClient.get('/dashboard/activity-logs');

  return response.data;
};

export const createActivityLog = async (payload) => {
  const response = await apiClient.post('/dashboard/activity-logs', payload);

  return response.data;
};

export const fetchNotifications = async () => {
  const response = await apiClient.get('/dashboard/notifications');

  return response.data;
};

export const createNotification = async (payload) => {
  const response = await apiClient.post('/dashboard/notifications', payload);

  return response.data;
};

export const deleteNotification = async (notificationId) => {
  await apiClient.delete(`/dashboard/notifications/${notificationId}`);
};