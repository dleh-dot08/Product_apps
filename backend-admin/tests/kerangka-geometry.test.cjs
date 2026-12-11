const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');
const engine = path.join(__dirname, '../public/packaging-asset/kerangka-geometry.js');
vm.runInThisContext(fs.readFileSync(engine, 'utf8'));
const { build, fromConfiguration } = globalThis.KerangkaGeometry;
const sample = { length: 600, width: 400, height: 800, clearanceHorizontal: 5, clearanceVertical: 10,
    boardThickness: 15, cornerWidth: 80, frameWidth: 80, sideLevels: 2,
    baseType: 'B2', topType: 'T2', deckWidth: 100, maxDeckGap: 30,
    runnerHeight: 90, runnerThickness: 15, runnerCount: 3, bottomBattenCount: 2, topReinforcementCount: 2 };
const close = (a, b) => assert.ok(Math.abs(a - b) < 1e-8, `${a} != ${b}`);

test('reference B2/T2 produces 640 x 440 x 945 mm and 33 real boards', () => {
    const r = build(sample);
    assert.equal(r.status, 'VALID');
    assert.deepEqual([r.dimensions.length, r.dimensions.width, r.dimensions.height], [640, 440, 945]);
    assert.equal(r.summary.totalPieces, 33);
    close(r.summary.totalLengthM, 17.36);
    close(r.summary.netAreaM2, 1.4122);
    close(r.summary.netVolumeM3, 0.021183);
    close(r.deckGapMm, 8);
    const deck = r.parts.filter(p => p.group === 'bottom-deck');
    assert.equal(deck.length, 6);
    deck.forEach(p => assert.deepEqual(p.cut, [440, 100, 15]));
});

test('all 12 base/top combinations fit envelope without overlapping wood', () => {
    for (const baseType of ['B0', 'B1', 'B2']) for (const topType of ['T0', 'T1', 'T2', 'T3']) {
        const r = build({ ...sample, baseType, topType });
        assert.equal(r.status, 'VALID');
        for (const p of r.parts) {
            p.size.forEach(n => assert.ok(n > 0 && Number.isFinite(n)));
            const max = [r.dimensions.length / 2, r.dimensions.bodyHeight + r.dimensions.topHeight, r.dimensions.width / 2];
            const min = [-max[0], -r.dimensions.bottomHeight, -max[2]];
            p.size.forEach((size, axis) => {
                assert.ok(p.position[axis] - size / 2 >= min[axis] - 1e-8, p.name);
                assert.ok(p.position[axis] + size / 2 <= max[axis] + 1e-8, p.name);
            });
        }
        for (let i = 0; i < r.parts.length; i++) for (let j = i + 1; j < r.parts.length; j++) {
            const a = r.parts[i], b = r.parts[j];
            const overlap = [0, 1, 2].every(axis => Math.min(a.position[axis] + a.size[axis] / 2, b.position[axis] + b.size[axis] / 2)
                - Math.max(a.position[axis] - a.size[axis] / 2, b.position[axis] - b.size[axis] / 2) > 1e-8);
            assert.equal(overlap, false, `${baseType}/${topType}: ${a.name} overlaps ${b.name}`);
        }
    }
});

test('B0/T0 and B1/T1 match reference totals and inactive inputs are optional', () => {
    const noBase = build({ ...sample, baseType: 'B0', topType: 'T0', runnerHeight: null, runnerCount: null });
    assert.equal(noBase.dimensions.height, 810);
    assert.equal(noBase.parts.length, 16);
    assert.ok(noBase.parts.every(p => p.group === 'corner' || p.group === 'side'));
    const flat = build({ ...sample, baseType: 'B1', topType: 'T1' });
    assert.equal(flat.dimensions.height, 840);
    assert.equal(flat.parts.length, 26);
});

test('T3 covers full footprint with eight boards and two flat battens', () => {
    const r = build({ ...sample, topType: 'T3' });
    assert.equal(r.parts.filter(p => p.group === 'top-cover').length, 8);
    assert.equal(r.parts.filter(p => p.group === 'top-rib').length, 2);
    assert.equal(r.dimensions.topHeight, 30);
    assert.equal(r.parts.filter(p => p.group === 'top-frame').length, 0);
});

test('invalid dimensions, overlapping ribs, fractional/negative quantities are rejected', () => {
    for (const changes of [{ cornerWidth: 15 }, { width: 100 }, { runnerThickness: 150 },
        { sideLevels: -1 }, { sideLevels: 1.5 }, { runnerCount: 2.2 }, { length: Infinity },
        { sideLevels: 12 }, { topReinforcementCount: 10 }]) {
        assert.equal(build({ ...sample, ...changes }).status, 'INVALID', JSON.stringify(changes));
    }
});

test('rotating configured board directions preserves material volume and envelope', () => {
    for (const changes of [{ runnerDirection: 'Vertikal' }, { deckDirection: 'Horizontal' }, { topDirection: 'Horizontal', topReinforcementCount: 1 }]) {
        const r = build({ ...sample, ...changes });
        assert.equal(r.status, 'VALID');
        assert.equal(r.dimensions.length, 640);
        assert.equal(r.dimensions.width, 440);
        for (const p of r.parts) close(p.size.reduce((a, b) => a * b, 1), p.cut.reduce((a, b) => a * b, 1));
    }
});

test('legacy configuration uses one package, independent side ribs, and explicit zero spacing', () => {
    const c = { length: 600, width: 400, height: 800, topSpacing: 300, bottomSpacing: 300,
        upperMaterial: { thickness: 15, width: 80 }, feetMaterial: { thickness: 15, width: 90 },
        bottomSupportMaterial: { thickness: 15, width: 80 }, bottomCoverMaterial: { thickness: 15, width: 100 },
        topCoverMaterial: { thickness: 15, width: 80 }, upperIncluded: true, feetIncluded: false,
        bottomCoverIncluded: false, bottomSupportIncluded: false, topCoverIncluded: false,
        topDirection: 'Vertikal', bottomGap: 30 };
    assert.equal(fromConfiguration(c).sideLevels, 2);
    assert.equal(fromConfiguration(c).baseType, 'B0');
    assert.equal(fromConfiguration(c).topType, 'T2');
    assert.equal(fromConfiguration({ ...c, topSpacing: 0 }).topType, 'T1');
    assert.equal(fromConfiguration({ ...c, upperIncluded: false }).topType, 'T0');
    assert.equal(fromConfiguration({ ...c, feetIncluded: true }).sideLevels, 2);
    assert.equal(fromConfiguration({ ...c, topCoverIncluded: true }).topType, 'T3');
    const openTop = fromConfiguration({ ...c, topCoverType: 'Tanpa Atap' });
    assert.equal(openTop.topType, 'T0');
    assert.equal(openTop.sideLevels, 2);
    assert.equal(fromConfiguration({ ...c, topCoverType: 'Rangka Keliling' }).topType, 'T1');
});

test('renderer reads the same saved and modal configuration and applies visibility controls', () => {
    const saved = { length: 600, width: 400, height: 800, jarak_penyanggah_atas: 300,
        jarak_penyanggah_bawah: 300, atas_penyangga_include: '1', atas_penyangga_material: 'PN01',
        atas_penyangga_arah: 'Vertikal', bawah_penutup_tipe: 'Tanpa Penutup', include_pallet_base: '0',
        bawah_penyangga_include: '0' };
    const modalValues = { s2_length: 600, s2_width: 400, s2_height: 800, s2_jarak_atas: 300,
        s2_jarak_bawah: 300, s2_pa_status: 'Include', s2_pa_material: 'PN01', s2_pa_arah: 'Vertikal',
        s2_pta_status: 'Rangka + Tulangan', s2_ptb_status: 'Tanpa Penutup', s2_kb_status: 'Exclude',
        s2_pb_status: 'Exclude' };
    let editing = false;
    const caption = { classList: { add() {}, remove() {} } };
    const meshes = [];
    class Vector {
        constructor(...v) { this.set(...v); }
        set(x, y, z) { Object.assign(this, { x, y, z }); }
    }
    const toggles = { 'vis-toggle-penyangga-atas': { checked: true } };
    const context = vm.createContext({
        activeDetails: [], currentView: 'iso', currentMaxDimension: 2, dimensionsVisible: true,
        THREE: { Vector3: Vector }, frameMaterial: {}, coverMaterial: {},
        dimensionGroup: { position: {} }, grid: { position: {} }, ground: { position: {} },
        document: {
            getElementById(id) {
                if (id === 'productSetupModal') return { classList: { contains: () => editing } };
                if (id === 'kerangka-model-status') return caption;
                if (id in modalValues) return { value: modalValues[id] };
                return toggles[id];
            },
            querySelector(selector) {
                const name = selector.match(/^\[name="([^"]+)"\]$/)?.[1];
                return name in saved ? { value: saved[name] } : null;
            }
        },
        addBeam(size, position) { const mesh = { size, position }; meshes.push(mesh); return mesh; },
        addDimensions() {}, setCameraView() {}, controls: { target: {}, update() {} }
    });
    context.window = context;
    vm.runInContext(fs.readFileSync(engine, 'utf8'), context);
    const renderer = fs.readFileSync(path.join(__dirname, '../resources/views/packaging/partials/_kerangka-renderer.blade.php'), 'utf8')
        .replace(/@json\(isset\(\$materials\)[^;]+;/, '[{code:"PN01",thickness:15,width:80}];')
        .replace(/@json\(\$calculation[^;]+;/, '"Rangka + Tulangan";');
    vm.runInContext(renderer, context);
    vm.runInContext('drawKerangkaCrate()', context);
    const first = JSON.stringify(context.kerangkaPreview);
    assert.equal(context.kerangkaPreview.status, 'VALID');
    assert.equal(context.kerangkaPreview.topType, 'T2');
    assert.equal(context.kerangkaPreview.dimensions.length, 630);
    editing = true;
    meshes.length = 0;
    vm.runInContext('drawKerangkaCrate()', context);
    assert.equal(JSON.stringify(context.kerangkaPreview), first);
    toggles['vis-toggle-penyangga-atas'].checked = false;
    meshes.length = 0;
    vm.runInContext('drawKerangkaCrate()', context);
    assert.ok(meshes.every(m => m.visible === false));
    modalValues.s2_length = 900;
    vm.runInContext('drawKerangkaCrate()', context);
    assert.equal(context.kerangkaPreview.dimensions.length, 930);
});
