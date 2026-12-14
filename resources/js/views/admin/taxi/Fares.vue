<script setup>
import { computed, onMounted, ref } from 'vue';
import { useToast } from 'primevue/usetoast';
import http, { apiError, apiPayload } from '@/api/http';

const toast = useToast();
const loading = ref(false);
const saving = ref(false);
const exampleKm = ref(10);
const vehicleOptions = [
    { label: 'Moto', value: 'Moto' },
    { label: 'Carro', value: 'Carro' },
];

const form = ref({
    base: 50,
    per_km: 25,
    minimum: 80,
    rides: [],
});

const money = (value) =>
    `${Number(value || 0).toLocaleString('pt-MZ', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} MZN`;

const preview = computed(() => {
    const distance = Number(exampleKm.value) || 0;
    const fare = Math.max(Number(form.value.minimum) || 0, (Number(form.value.base) || 0) + (Number(form.value.per_km) || 0) * distance);
    return (form.value.rides || []).map((ride) => ({
        code: ride.code,
        name: ride.name,
        amount: Math.round(fare * (Number(ride.multiplier) || 0) * 100) / 100,
    }));
});

const load = async () => {
    loading.value = true;
    try {
        const response = await http.get('/taxi-fares');
        form.value = apiPayload(response);
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Erro', detail: apiError(error, 'Não foi possível carregar os preços.'), life: 4000 });
    } finally {
        loading.value = false;
    }
};

const save = async () => {
    saving.value = true;
    try {
        const response = await http.put('/taxi-fares', form.value);
        form.value = apiPayload(response);
        toast.add({ severity: 'success', summary: 'Preços guardados', life: 2500 });
    } catch (error) {
        toast.add({ severity: 'error', summary: 'Erro', detail: apiError(error, 'Não foi possível guardar os preços.'), life: 4000 });
    } finally {
        saving.value = false;
    }
};

onMounted(load);
</script>

<template>
    <div class="flex flex-col gap-4">
        <div class="card">
            <div class="mb-4">
                <h2 class="m-0">Preços de viagem</h2>
                <p class="text-muted-color mt-1 mb-0">
                    A Txopela usa a tarifa da distância. As outras classes multiplicam esse valor. O factor 1 mantém o mesmo preço.
                </p>
            </div>

            <div class="grid grid-cols-12 gap-3">
                <div class="col-span-12 md:col-span-4">
                    <label class="font-semibold block mb-2">Base (MZN)</label>
                    <InputNumber v-model="form.base" class="w-full" :min="0" :minFractionDigits="0" :maxFractionDigits="2" :disabled="loading" />
                </div>
                <div class="col-span-12 md:col-span-4">
                    <label class="font-semibold block mb-2">Por km (MZN)</label>
                    <InputNumber v-model="form.per_km" class="w-full" :min="0" :minFractionDigits="0" :maxFractionDigits="2" :disabled="loading" />
                </div>
                <div class="col-span-12 md:col-span-4">
                    <label class="font-semibold block mb-2">Mínimo (MZN)</label>
                    <InputNumber v-model="form.minimum" class="w-full" :min="0" :minFractionDigits="0" :maxFractionDigits="2" :disabled="loading" />
                </div>
            </div>
        </div>

        <div class="card">
            <h3 class="mt-0 mb-3">Classes</h3>
            <div v-for="ride in form.rides" :key="ride.code" class="grid grid-cols-12 gap-3 mb-3">
                <div class="col-span-12 md:col-span-3">
                    <label class="font-semibold block mb-2">Nome</label>
                    <InputText v-model="ride.name" class="w-full" :disabled="loading" />
                </div>
                <div class="col-span-12 md:col-span-3">
                    <label class="font-semibold block mb-2">Descrição</label>
                    <InputText v-model="ride.detail" class="w-full" :disabled="loading" />
                </div>
                <div class="col-span-6 md:col-span-3">
                    <label class="font-semibold block mb-2">Factor</label>
                    <InputNumber v-model="ride.multiplier" class="w-full" :min="0.01" :max="20" :minFractionDigits="2" :maxFractionDigits="4" :disabled="loading" />
                </div>
                <div class="col-span-6 md:col-span-3">
                    <label class="font-semibold block mb-2">Motorista</label>
                    <Select v-model="ride.vehicle" :options="vehicleOptions" optionLabel="label" optionValue="value" class="w-full" :disabled="loading" />
                </div>
            </div>

            <div class="flex flex-col md:flex-row md:items-end gap-3 mt-2">
                <div class="w-full md:w-14rem">
                    <label class="font-semibold block mb-2">Exemplo (km)</label>
                    <InputNumber v-model="exampleKm" class="w-full" :min="0" :maxFractionDigits="1" />
                </div>
                <div class="flex flex-wrap gap-3 text-sm">
                    <span v-for="item in preview" :key="item.code">
                        <strong>{{ item.name }}</strong> {{ money(item.amount) }}
                    </span>
                </div>
                <Button label="Guardar" icon="pi pi-save" class="md:ml-auto" :loading="saving" :disabled="loading" @click="save" />
            </div>
        </div>
    </div>
</template>
