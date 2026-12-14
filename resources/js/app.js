import './bootstrap';
import Alpine from 'alpinejs';
import Cropper from 'cropperjs';

window.Alpine = Alpine;
window.Cropper = Cropper;

Alpine.data('appLayout', () => ({
    mobileNav: false,
    userMenu: false,
    get mobileNavClosed() {
        return !this.mobileNav;
    },
    get mobileNavClasses() {
        return this.mobileNav ? 'translate-x-0' : '-translate-x-full lg:translate-x-0';
    },
    toggleMobileNav() {
        this.mobileNav = !this.mobileNav;
    },
    closeMobileNav() {
        this.mobileNav = false;
    },
    closeMobileNavAfterLink(event) {
        if (event.target.closest('a')) {
            this.mobileNav = false;
        }
    },
    toggleUserMenu() {
        this.userMenu = !this.userMenu;
    },
    closeUserMenu() {
        this.userMenu = false;
    },
}));

Alpine.data('accountSettings', () => ({
    openPasswordModal: false,
    showCurrentPassword: false,
    showNewPassword: false,
    showPasswordConfirmation: false,
    init() {
        this.openPasswordModal = this.$el.dataset.openPasswordModal === 'true';
    },
    get currentPasswordType() {
        return this.showCurrentPassword ? 'text' : 'password';
    },
    get newPasswordType() {
        return this.showNewPassword ? 'text' : 'password';
    },
    get confirmationPasswordType() {
        return this.showPasswordConfirmation ? 'text' : 'password';
    },
    get currentPasswordLabel() {
        return this.showCurrentPassword ? 'Sembunyikan kata sandi saat ini' : 'Tampilkan kata sandi saat ini';
    },
    get newPasswordLabel() {
        return this.showNewPassword ? 'Sembunyikan kata sandi baru' : 'Tampilkan kata sandi baru';
    },
    get confirmationPasswordLabel() {
        return this.showPasswordConfirmation ? 'Sembunyikan konfirmasi kata sandi' : 'Tampilkan konfirmasi kata sandi';
    },
    get hideCurrentPasswordIcon() {
        return !this.showCurrentPassword;
    },
    get hideNewPasswordIcon() {
        return !this.showNewPassword;
    },
    get hideConfirmationPasswordIcon() {
        return !this.showPasswordConfirmation;
    },
    showPasswordModal() {
        this.openPasswordModal = true;
    },
    hidePasswordModal() {
        this.openPasswordModal = false;
    },
    toggleCurrentPassword() {
        this.showCurrentPassword = !this.showCurrentPassword;
    },
    toggleNewPassword() {
        this.showNewPassword = !this.showNewPassword;
    },
    toggleConfirmationPassword() {
        this.showPasswordConfirmation = !this.showPasswordConfirmation;
    },
}));

Alpine.data('loginBanner', () => ({
    active: 0,
    total: 0,
    init() {
        this.total = Number(this.$el.dataset.total);
        if (this.total > 1) {
            window.setInterval(() => {
                this.active = (this.active + 1) % this.total;
            }, 4500);
        }
    },
    get isCurrentSlide() {
        return this.active === Number(this.$el.dataset.slideIndex);
    },
    get slideDotClass() {
        return this.isCurrentSlide ? 'w-8 bg-lime-300' : 'w-2.5 bg-white/30 hover:bg-white/60';
    },
    selectSlide(event) {
        this.active = Number(event.currentTarget.dataset.slideIndex);
    },
}));

Alpine.data('classStudents', () => ({
    addStudentsOpen: false,
    selectedStudentIds: [],
    init() {
        this.addStudentsOpen = this.$el.dataset.addStudentsOpen === 'true';
        this.selectedStudentIds = JSON.parse(this.$el.dataset.selectedStudentIds || '[]');
    },
    openModal() {
        this.addStudentsOpen = true;
    },
    closeModal() {
        this.addStudentsOpen = false;
    },
    get hasNoSelectedStudents() {
        return this.selectedStudentIds.length === 0;
    },
}));

Alpine.data('enrollmentBulk', () => ({
    selectedStudentIds: [],
    search: '',
    currentClassFilter: 'all',
    hasClasses: false,
    init() {
        this.selectedStudentIds = JSON.parse(this.$el.dataset.selectedStudentIds || '[]');
        this.hasClasses = this.$root.dataset.hasClasses === 'true';
    },
    matchesStudent(searchText, classId) {
        const matchesSearch = searchText.includes(this.search.trim().toLocaleLowerCase());
        const matchesClass = this.currentClassFilter === 'all' || this.currentClassFilter === classId;

        return matchesSearch && matchesClass;
    },
    selectVisible() {
        const visibleIds = [...this.$root.querySelectorAll('[data-enrollment-student]')]
            .filter((row) => this.matchesStudent(row.dataset.search, row.dataset.classId))
            .map((row) => Number(row.dataset.studentId));
        this.selectedStudentIds = [...new Set([...this.selectedStudentIds, ...visibleIds])];
    },
    clearSelection() {
        this.selectedStudentIds = [];
    },
    get cannotSubmit() {
        return this.selectedStudentIds.length === 0 || !this.hasClasses;
    },
    get visibleCount() {
        return [...this.$root.querySelectorAll('[data-enrollment-student]')]
            .filter((row) => this.matchesStudent(row.dataset.search, row.dataset.classId)).length;
    },
}));

Alpine.data('enrollmentRoster', () => ({
    classFilter: 'all',
    init() {
        this.classFilter = this.$el.dataset.classFilter || 'all';
    },
    matchesClass(classId) {
        return this.classFilter === 'all' || this.classFilter === classId;
    },
    get visibleCount() {
        return [...this.$root.querySelectorAll('[data-enrollment-roster-row]')]
            .filter((row) => this.matchesClass(row.dataset.classId)).length;
    },
}));

Alpine.data('classPromotion', () => ({
    selectedStudentIds: [],
    init() {
        this.selectedStudentIds = JSON.parse(this.$root.dataset.selectedStudentIds || '[]');
    },
    studentIdsForClass(classId) {
        return [...this.$root.querySelectorAll(`[data-promotion-student][data-source-class-id="${classId}"]`)]
            .filter((input) => !input.disabled)
            .map((input) => Number(input.value));
    },
    selectedCountForClass(classId) {
        return this.studentIdsForClass(classId)
            .filter((studentId) => this.selectedStudentIds.includes(studentId)).length;
    },
    allStudentsSelected(classId) {
        const studentIds = this.studentIdsForClass(classId);
        return studentIds.length > 0 && studentIds.every((studentId) => this.selectedStudentIds.includes(studentId));
    },
    toggleClassStudents(classId) {
        const studentIds = this.studentIdsForClass(classId);
        if (this.allStudentsSelected(classId)) {
            this.selectedStudentIds = this.selectedStudentIds.filter((studentId) => !studentIds.includes(studentId));
            return;
        }

        this.selectedStudentIds = [...new Set([...this.selectedStudentIds, ...studentIds])];
    },
    get cannotSubmit() {
        return this.selectedStudentIds.length === 0;
    },
}));

Alpine.data('userRoleForm', () => ({
    role: '',
    init() {
        this.role = this.$el.dataset.role;
    },
    get isStudent() {
        return this.role === 'siswa';
    },
}));

Alpine.data('scoreEditor', () => ({
    mc: 0,
    essay: 0,
    init() {
        this.mc = Number(this.$el.dataset.mc);
        this.essay = Number(this.$el.dataset.essay);
    },
}));

Alpine.data('quizWeightEditor', () => ({
    mc: 0,
    essay: 0,
    init() {
        this.mc = Number(this.$el.dataset.mc);
        this.essay = Number(this.$el.dataset.essay);
    },
    syncFromMc() {
        this.mc = Math.min(100, Math.max(0, parseInt(this.mc, 10) || 0));
        this.essay = 100 - this.mc;
    },
    syncFromEssay() {
        this.essay = Math.min(100, Math.max(0, parseInt(this.essay, 10) || 0));
        this.mc = 100 - this.essay;
    },
    get totalClass() {
        return (parseInt(this.mc, 10) + parseInt(this.essay, 10)) === 100
            ? 'text-emerald-700'
            : 'text-rose-600';
    },
    get totalLabel() {
        return (parseInt(this.mc, 10) || 0) + (parseInt(this.essay, 10) || 0) + '%';
    },
}));

Alpine.data('questionType', () => ({
    type: 'multiple_choice',
    selectMultipleChoice() {
        this.type = 'multiple_choice';
    },
    selectEssay() {
        this.type = 'essay';
    },
    get isMultipleChoice() {
        return this.type === 'multiple_choice';
    },
    get isEssay() {
        return this.type === 'essay';
    },
    get multipleChoiceButtonClass() {
        return this.isMultipleChoice ? 'bg-white shadow text-emerald-700 font-bold' : 'text-slate-600 hover:text-slate-900 font-medium';
    },
    get essayButtonClass() {
        return this.isEssay ? 'bg-white shadow text-purple-700 font-bold' : 'text-slate-600 hover:text-slate-900 font-medium';
    },
}));
Alpine.data('questionImport', () => ({
    dragging: false,
    fileName: '',
    startDragging() {
        this.dragging = true;
    },
    stopDragging() {
        this.dragging = false;
    },
    updateFileName(event) {
        this.fileName = event.target.files.length ? event.target.files[0].name : '';
    },
    handleDrop(event) {
        this.dragging = false;
        this.$refs.file.files = event.dataTransfer.files;
        this.updateFileName({ target: this.$refs.file });
    },
    get dropZoneClass() {
        return this.dragging ? 'border-emerald-500 bg-emerald-50' : 'border-slate-300 bg-slate-50 hover:border-emerald-400 hover:bg-emerald-50/40';
    },
    get hasNoFileName() {
        return this.fileName.length === 0;
    },
}));
Alpine.data('quizPicker', (quizzes, selectedQuizId) => window.quizPicker(quizzes, selectedQuizId));
Alpine.data('bannerCropper', (options) => window.bannerCropper(options));
Alpine.data('quizExamApp', () => window.quizExamApp());
Alpine.data('liveExamMonitoring', () => window.liveExamMonitoring());

Alpine.start();

document.addEventListener('submit', (event) => {
    const form = event.target;
    const message = form instanceof HTMLFormElement ? form.dataset.confirm : null;

    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
}, true);

document.addEventListener('click', (event) => {
    const target = event.target instanceof Element ? event.target.closest('[data-confirm-click]') : null;

    if (target && !window.confirm(target.dataset.confirmClick || 'Apakah Anda yakin?')) {
        event.preventDefault();
    }

    if (event.target instanceof Element && event.target.closest('[data-print]')) {
        window.print();
    }
}, true);

document.addEventListener('error', (event) => {
    if (event.target instanceof HTMLImageElement && event.target.hasAttribute('data-remove-on-error')) {
        event.target.remove();
    }
}, true);

document.addEventListener('load', (event) => {
    if (event.target instanceof HTMLImageElement && event.target.hasAttribute('data-avatar-preview')) {
        event.target.classList.remove('hidden');
        document.getElementById(event.target.dataset.avatarFallback || '')?.classList.add('hidden');
    }
}, true);
