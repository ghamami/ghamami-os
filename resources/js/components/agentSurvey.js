import { api } from '../api';

export default (config) => ({
    submitting: false,
    surveyId: config.firstSurveyId ? String(config.firstSurveyId) : '',
    customerId: config.firstCustomerId ? String(config.firstCustomerId) : '',
    answers: {},
    notes: '',

    async submit() {
        if (this.submitting || !this.surveyId || !this.customerId) return;
        this.submitting = true;

        const res = await api('post', config.storeUrl, {
            survey_id: Number(this.surveyId),
            customer_id: Number(this.customerId),
            answers: this.answers,
            notes: this.notes || null,
        });

        this.submitting = false;
        if (res.ok) {
            this.answers = {};
            this.notes = '';
            setTimeout(() => window.location.reload(), 600);
        }
    },
});
