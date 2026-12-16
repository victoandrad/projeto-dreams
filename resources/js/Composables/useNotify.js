import { useToast } from 'primevue/usetoast';

// Os quatro tipos de aviso do sistema. Quanto mais grave, mais tempo na tela.
const TYPES = {
    success: { severity: 'success', summary: 'Sucesso', life: 4000 },
    info: { severity: 'info', summary: 'Informação', life: 5000 },
    warning: { severity: 'warn', summary: 'Aviso', life: 6000 },
    danger: { severity: 'error', summary: 'Erro', life: 8000 },
};

export function useNotify() {
    const toast = useToast();

    return Object.fromEntries(
        Object.entries(TYPES).map(([type, options]) => [type, (detail) => toast.add({ ...options, detail })]),
    );
}
