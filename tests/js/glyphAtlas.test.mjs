import assert from 'node:assert/strict';
import test from 'node:test';
import {
  GLYPH_CATEGORIES,
  CATEGORY_INDEX_MAP,
  getCategoryGlyphIndex,
  createGlyphAtlasTexture,
  createGlyphMaterial,
} from '../../resources/js/lib/globe/glyphAtlas.js';

// Минимальная заглушка 2D-контекста: createGlyphAtlasTexture рисует глифы,
// но для проверки ориентации текстуры важны только размеры канваса и flipY.
function createFakeContext() {
  const noop = () => {};
  return {
    fillStyle: '',
    strokeStyle: '',
    lineWidth: 0,
    font: '',
    textAlign: '',
    textBaseline: '',
    fillRect: noop,
    strokeRect: noop,
    fillText: noop,
  };
}

function installFakeDocument() {
  const previous = globalThis.document;
  const ctx = createFakeContext();
  globalThis.document = {
    createElement(tag) {
      if (tag !== 'canvas') throw new Error(`unexpected element: ${tag}`);
      return {
        width: 0,
        height: 0,
        getContext(kind) {
          return kind === '2d' ? ctx : null;
        },
      };
    },
  };
  return () => {
    if (previous === undefined) {
      delete globalThis.document;
    } else {
      globalThis.document = previous;
    }
  };
}

test('CATEGORY_INDEX_MAP покрывает все 8 категорий атласа', () => {
  assert.equal(GLYPH_CATEGORIES.length, 8);
  assert.deepEqual(Object.keys(CATEGORY_INDEX_MAP).sort(), GLYPH_CATEGORIES.map((c) => c.id).sort());

  GLYPH_CATEGORIES.forEach((category, index) => {
    assert.equal(CATEGORY_INDEX_MAP[category.id], index, `${category.id} должен быть в колонке ${index}`);
  });
});

test('getCategoryGlyphIndex возвращает колонку категории и 7 для неизвестных', () => {
  assert.equal(getCategoryGlyphIndex('STARLINK'), 0);
  assert.equal(getCategoryGlyphIndex('ONEWEB'), 1);
  assert.equal(getCategoryGlyphIndex('NAVIGATION'), 2);
  assert.equal(getCategoryGlyphIndex('TELESCOPE'), 3);
  assert.equal(getCategoryGlyphIndex('ISS'), 4);
  assert.equal(getCategoryGlyphIndex('IRIDIUM'), 5);
  assert.equal(getCategoryGlyphIndex('WEATHER'), 6);
  assert.equal(getCategoryGlyphIndex('OTHER'), 7);

  // Фоллбеки: «×» для пустых и незнакомых значений
  assert.equal(getCategoryGlyphIndex(null), 7);
  assert.equal(getCategoryGlyphIndex(undefined), 7);
  assert.equal(getCategoryGlyphIndex(''), 7);
  assert.equal(getCategoryGlyphIndex('SOMETHING_NEW'), 7);
  // Регистр важен: карта работает по каноническим id в верхнем регистре
  assert.equal(getCategoryGlyphIndex('starlink'), 7);
});

test('createGlyphAtlasTexture отключает flipY, чтобы ряд 0 читался сверху', () => {
  const restore = installFakeDocument();
  try {
    const texture = createGlyphAtlasTexture();
    assert.ok(texture, 'текстура должна создаваться при наличии document');

    // Ключевой инвариант: uv.y = 0 → верхняя строка canvas (ряд 0, обычный глиф).
    // По умолчанию THREE.CanvasTexture ставит flipY = true, и ряды/буквы
    // переворачиваются относительно gl_PointCoord.y.
    assert.equal(texture.flipY, false);

    // Атлас 8 колонок × 2 ряда по 128px
    assert.equal(texture.image.width, 8 * 128);
    assert.equal(texture.image.height, 2 * 128);
  } finally {
    restore();
  }
});

test('createGlyphMaterial выбирает ряд через gl_PointCoord.y без переворота', () => {
  const material = createGlyphMaterial(null, { globeRadius: 100, baseSize: 16, pixelRatio: 1 });

  try {
    const fragment = material.fragmentShader;

    // Формула выборки должна складывать ряд с gl_PointCoord.y (0 = верх спрайта).
    assert.ok(
      fragment.includes('(row + gl_PointCoord.y) / 2.0'),
      'ожидается формула (row + gl_PointCoord.y) / 2.0',
    );
    assert.ok(fragment.includes('(col + gl_PointCoord.x) / 8.0'));
    // Строка выделения берётся из инвертированного ряда атласа
    assert.ok(fragment.includes('float row = vIsSelected > 0.5 ? 1.0 : 0.0;'));

    assert.equal(material.transparent, true);
    assert.equal(material.depthWrite, false);
    assert.equal(material.uniforms.uBaseSize.value, 16);
  } finally {
    material.dispose();
  }
});
