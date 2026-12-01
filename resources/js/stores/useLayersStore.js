import { defineStore } from 'pinia';
import { ref } from 'vue';

const STORAGE_KEY = 'eol.layers.v1';

const DEFAULT_LAYERS = {
  grid: true,
  orbits: true,
  atmosphere: true,
  labels: false,
  terminator: true,
};

/**
 * Читает сохранённое состояние слоёв из localStorage.
 *
 * @returns {typeof DEFAULT_LAYERS}
 */
function getInitialLayers() {
  const layers = { ...DEFAULT_LAYERS };
  if (typeof window === 'undefined' || !window.localStorage) {
    return layers;
  }
  try {
    const raw = window.localStorage.getItem(STORAGE_KEY);
    if (raw) {
      const parsed = JSON.parse(raw);
      if (parsed && typeof parsed === 'object') {
        for (const key of Object.keys(DEFAULT_LAYERS)) {
          if (typeof parsed[key] === 'boolean') {
            layers[key] = parsed[key];
          }
        }
      }
    }
  } catch {}
  return layers;
}

/**
 * Хранилище видимости слоёв 3D-сцены глобуса.
 * Синхронизируется целиком с localStorage['eol.layers.v1'].
 */
export const useLayersStore = defineStore('layers', () => {
  const initial = getInitialLayers();

  /** @type {import('vue').Ref<boolean>} Сетка координат на поверхности */
  const grid = ref(initial.grid);

  /** @type {import('vue').Ref<boolean>} Орбитальные траектории */
  const orbits = ref(initial.orbits);

  /** @type {import('vue').Ref<boolean>} Слой атмосферного свечения / силуэт */
  const atmosphere = ref(initial.atmosphere);

  /** @type {import('vue').Ref<boolean>} Текстовые метки спутников */
  const labels = ref(initial.labels);

  /** @type {import('vue').Ref<boolean>} Линия терминатора день/ночь */
  const terminator = ref(initial.terminator);

  /** @type {import('vue').Ref<boolean>} Орбита выбранного аппарата (кнопка ОРБИТА) */
  const selectedOrbit = ref(true);

  /** @type {import('vue').Ref<boolean>} Наземный след выбранного аппарата (кнопка СЛЕД) */
  const selectedTrack = ref(true);

  /**
   * Сохраняет текущее состояние всех слоёв в localStorage.
   */
  function persist() {
    if (typeof window !== 'undefined' && window.localStorage) {
      try {
        const payload = {
          grid: grid.value,
          orbits: orbits.value,
          atmosphere: atmosphere.value,
          labels: labels.value,
          terminator: terminator.value,
        };
        window.localStorage.setItem(STORAGE_KEY, JSON.stringify(payload));
      } catch {}
    }
  }

  /**
   * Переключает видимость указанного слоя (только известные ключи).
   *
   * @param {'grid'|'orbits'|'atmosphere'|'labels'|'terminator'} layer
   */
  function toggle(layer) {
    if (layer === 'grid') {
      grid.value = !grid.value;
    } else if (layer === 'orbits') {
      orbits.value = !orbits.value;
      // Включение мастер-слоя возвращает и под-слои, если оба были выключены —
      // иначе ОРБИТА/СЛЕД остаются «мёртвыми» при включённом ORBITS.
      if (orbits.value && !selectedOrbit.value && !selectedTrack.value) {
        selectedOrbit.value = true;
        selectedTrack.value = true;
      }
    } else if (layer === 'atmosphere') {
      atmosphere.value = !atmosphere.value;
    } else if (layer === 'labels') {
      labels.value = !labels.value;
    } else if (layer === 'terminator') {
      terminator.value = !terminator.value;
    } else {
      return;
    }

    persist();
  }

  /**
   * Включает/выключает орбиту выбранного аппарата.
   * Включение поднимает мастер-слой ORBITS, иначе линия не отрисуется.
   *
   * @param {boolean} val
   */
  function setSelectedOrbit(val) {
    selectedOrbit.value = !!val;
    if (selectedOrbit.value && !orbits.value) {
      orbits.value = true;
      persist();
    }
  }

  /**
   * Включает/выключает наземный след выбранного аппарата.
   * Включение поднимает мастер-слой ORBITS, иначе линия не отрисуется.
   *
   * @param {boolean} val
   */
  function setSelectedTrack(val) {
    selectedTrack.value = !!val;
    if (selectedTrack.value && !orbits.value) {
      orbits.value = true;
      persist();
    }
  }

  return {
    grid,
    orbits,
    atmosphere,
    labels,
    terminator,
    selectedOrbit,
    selectedTrack,
    toggle,
    setSelectedOrbit,
    setSelectedTrack,
  };
});

export default useLayersStore;
