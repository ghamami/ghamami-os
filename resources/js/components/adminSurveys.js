import { api } from '../api';

export default (config) => ({
    saving: false,
    title: '',
    description: '',
    is_active: true,
    questions: [
        { question: '', type: 'score', options: '' },
    ],

    addQuestion() {
        this.questions.push({ question: '', type: 'score', options: '' });
    },

    removeQuestion(index) {
        if (this.questions.length > 1) {
            this.questions.splice(index, 1);
        }
    },

    async createSurvey() {
        if (this.saving || !(this.title || '').trim()) return;
        this.saving = true;

        const res = await api('post', config.storeUrl, {
            title: this.title,
            description: this.description || null,
            is_active: !!this.is_active,
            questions: this.questions,
        });

        this.saving = false;
        if (res.ok) {
            setTimeout(() => window.location.reload(), 600);
        }
    },

    async toggleSurvey(id) {
        const url = config.toggleUrlTemplate.replace('__ID__', id);
        const res = await api('post', url, {});
        if (res.ok) {
            setTimeout(() => window.location.reload(), 500);
        }
    },
});
