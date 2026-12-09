<script setup>
import { computed, onMounted, onUnmounted, reactive, ref } from 'vue';
import LocationVisualEffect from './LocationVisualEffect.vue';

const props = defineProps({ initial: { type: Object, required: true } });
const saved = props.initial.effect ?? {};
const effect = reactive({
    preset: saved.preset ?? '',
    placement: saved.placement ?? 'image',
    position: saved.position ?? 'right',
    size: Number(saved.size ?? 100),
    structure_id: saved.structure_id ?? '',
    intensity: Number(saved.intensity ?? 100),
    speed: Number(saved.speed ?? 100),
    density: Number(saved.density ?? 100),
    points: { runes: [...(saved.points?.runes ?? [])], embers: [...(saved.points?.embers ?? [])] },
});
const newImage = ref(null);
const deleteImage = ref(false);
const image = computed(() => newImage.value ?? (deleteImage.value ? null : props.initial.image));
const isTree = computed(() => effect.preset === 'holiday_tree');
const supportsPoints = computed(() => effect.preset === 'bottomless_well');
const pointType = ref('runes');
const x = ref(50);
const y = ref(50);
const pointTypes = { runes: 'Руны', embers: 'Источники искр' };
const imageSettings = [
    { key: 'intensity', label: 'Яркость (%)', min: 25, max: 150 },
    { key: 'speed', label: 'Скорость (%)', min: 50, max: 200 },
    { key: 'density', label: 'Плотность частиц (%)', min: 25, max: 100 },
];
const previewEffect = computed(() => ({
    ...effect,
    points: Object.fromEntries(Object.entries(effect.points).filter(([, points]) => points.length > 0)),
}));
const listeners = new AbortController();

function changePreset() {
    effect.placement = isTree.value ? 'background' : 'image';
}

function syncImage(event) {
    if (newImage.value) URL.revokeObjectURL(newImage.value);
    const file = event.currentTarget.files[0];
    newImage.value = file ? URL.createObjectURL(file) : null;
}

function addPoint(pointX, pointY) {
    const points = effect.points[pointType.value];
    if (points.length >= 32 || typeof pointX !== 'number' || typeof pointY !== 'number'
        || pointX < 0 || pointX > 100 || pointY < 0 || pointY > 100) return;

    points.push([Number(pointX.toFixed(1)), Number(pointY.toFixed(1))]);
}

function addPointFromPreview(event) {
    if (!supportsPoints.value) return;
    const art = event.currentTarget.querySelector('img');
    if (!art) return;
    const rect = art.getBoundingClientRect();
    addPoint((event.clientX - rect.left) / rect.width * 100, (event.clientY - rect.top) / rect.height * 100);
}

onMounted(() => {
    const file = document.getElementById('location-image');
    const deletion = document.getElementById('location-delete-image');
    file?.addEventListener('change', syncImage, { signal: listeners.signal });
    deletion?.addEventListener('change', () => { deleteImage.value = deletion.checked; }, { signal: listeners.signal });
});
onUnmounted(() => {
    listeners.abort();
    if (newImage.value) URL.revokeObjectURL(newImage.value);
});
</script>

<template>
    <fieldset class="mb-3">
        <legend class="h5 mb-2">Эффекты локации</legend>
        <div class="form-group">
            <label for="location-effect">Эффект</label>
            <select id="location-effect" v-model="effect.preset" name="visual_effect[preset]" class="form-control" @change="changePreset">
                <option value="">Без эффекта</option>
                <option v-for="(label, id) in initial.presets" :key="id" :value="id">{{ label }}</option>
            </select>
        </div>
        <template v-if="effect.preset">
            <div class="form-group">
                <label for="location-effect-placement">Размещение</label>
                <select id="location-effect-placement" v-model="effect.placement" name="visual_effect[placement]" class="form-control">
                    <option value="image">В рамке картинки</option>
                    <option value="background">Фоном локации</option>
                </select>
            </div>
            <template v-if="isTree">
                <p class="text-muted small">Используется встроенная картинка ёлки.</p>
                <div class="form-group">
                    <label for="location-effect-position">Положение</label>
                    <select id="location-effect-position" v-model="effect.position" name="visual_effect[position]" class="form-control">
                        <option value="left">Слева внизу</option>
                        <option value="center">По центру внизу</option>
                        <option value="right">Справа внизу</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="location-effect-size">Размер (%)</label>
                    <input id="location-effect-size" v-model.number="effect.size" type="number" name="visual_effect[size]"
                           min="25" max="140" required class="form-control">
                </div>
                <div class="form-group">
                    <label for="location-effect-structure">Открыть строение по клику</label>
                    <select id="location-effect-structure" v-model="effect.structure_id" name="visual_effect[structure_id]" class="form-control">
                        <option value="">Без перехода</option>
                        <option v-for="structure in initial.structures" :key="structure.id" :value="structure.id">
                            [{{ structure.id }}] {{ structure.name }}
                        </option>
                    </select>
                </div>
            </template>
            <template v-else>
                <div class="row">
                    <div v-for="setting in imageSettings" :key="setting.key" class="col-sm-4 form-group">
                        <label :for="'location-effect-' + setting.key">{{ setting.label }}</label>
                        <input :id="'location-effect-' + setting.key" v-model.number="effect[setting.key]" :name="'visual_effect[' + setting.key + ']'"
                               :min="setting.min" :max="setting.max" type="number" required class="form-control">
                    </div>
                </div>
                <p v-if="!image" class="text-muted small">Для предпросмотра эффекта загрузите изображение локации.</p>
                <div v-else-if="supportsPoints" class="form-group">
                    <label for="location-effect-points">Точки на изображении</label>
                    <select id="location-effect-points" v-model="pointType" class="form-control" aria-describedby="location-point-help">
                        <option v-for="(label, type) in pointTypes" :key="type" :value="type">{{ label }}</option>
                    </select>
                    <p id="location-point-help" class="text-muted small mt-1">Кликните по предпросмотру или добавьте координаты в процентах. Свои точки заменяют стандартные.</p>
                    <div class="form-inline mb-2">
                        <label for="location-point-x" class="me-1">X</label>
                        <input id="location-point-x" v-model.number="x" type="number" min="0" max="100" step="0.1" class="form-control location-point-input me-2">
                        <label for="location-point-y" class="me-1">Y</label>
                        <input id="location-point-y" v-model.number="y" type="number" min="0" max="100" step="0.1" class="form-control location-point-input me-2">
                        <button type="button" class="btn btn-default btn-sm" @click="addPoint(x, y)">Добавить</button>
                    </div>
                    <button v-if="effect.points[pointType].length" type="button" class="btn btn-default btn-sm"
                            @click="effect.points[pointType] = []">Вернуть стандартные точки</button>
                </div>
                <template v-if="supportsPoints">
                    <template v-for="(points, type) in effect.points" :key="type">
                        <template v-for="(point, index) in points" :key="index">
                            <input v-for="(coordinate, axis) in point" :key="axis" type="hidden"
                                   :name="`visual_effect[points][${type}][${index}][${axis}]`" :value="coordinate">
                        </template>
                    </template>
                </template>
            </template>
            <div v-if="isTree || image" class="location-effect-preview" :class="{
                     'location-effect-preview--tree': isTree, 'location-effect-preview--points': supportsPoints,
                 }" @click="addPointFromPreview">
                <img v-if="isTree && effect.placement === 'image' && image" :src="image" alt="">
                <LocationVisualEffect :effect="previewEffect" :image="image" :name="initial.name" preview />
                <template v-if="supportsPoints">
                    <span v-for="(point, index) in effect.points[pointType]" :key="index"
                          class="location-effect-marker" :style="{ left: point[0] + '%', top: point[1] + '%' }"
                          aria-hidden="true">{{ index + 1 }}</span>
                </template>
            </div>
            <div v-if="supportsPoints && effect.points[pointType].length" class="mt-2 d-flex flex-wrap gap-1">
                <button v-for="(point, index) in effect.points[pointType]" :key="index" type="button" class="btn btn-default btn-sm"
                        :aria-label="'Удалить точку ' + (index + 1)" @click="effect.points[pointType].splice(index, 1)">
                    {{ index + 1 }} ×
                </button>
            </div>
        </template>
    </fieldset>
</template>

<style scoped>
.location-point-input { width: 75px; }
.location-effect-preview {
    position: relative;
    overflow: hidden;
    width: min(100%, 420px);
    background: #30251d;
}
.location-effect-preview--tree { min-height: 230px; }
.location-effect-preview--points { cursor: crosshair; }
.location-effect-preview > img { display: block; width: 100%; height: auto; }
.location-effect-marker {
    position: absolute;
    transform: translate(-50%, -50%);
    pointer-events: none;
    padding: 0 4px;
    border-radius: 50%;
    background: #fff;
    color: #28202a;
    font-size: 10px;
}
</style>
