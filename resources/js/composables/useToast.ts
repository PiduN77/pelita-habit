import { toast } from 'vue-sonner';

export const notify = (message: string): void => void toast(message);

export const notifyError = (message: string): void => void toast.error(message);
