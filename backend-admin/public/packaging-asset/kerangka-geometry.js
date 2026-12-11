(function (root) {
    'use strict';

    // Pure geometry in mm. Each cut board has one matching render primitive.
    function build(input) {
        const p = Object.assign({ clearanceHorizontal: 0, clearanceVertical: 0,
            baseType: 'B0', topType: 'T0', sideLevels: 0, topReinforcementCount: 0,
            bottomBattenCount: 0, maxDeckGap: 0, runnerDirection: 'Horizontal',
            deckDirection: 'Vertikal', topDirection: 'Vertikal' }, input);
        const errors = [];
        const numeric = (key, min, integer = false) => {
            const n = Number(p[key]);
            if (!Number.isFinite(n) || n < min || (integer && !Number.isInteger(n))) errors.push('Nilai ' + key + ' tidak valid.');
            p[key] = n;
        };
        ['length', 'width', 'height', 'boardThickness', 'cornerWidth'].forEach(k => numeric(k, Number.EPSILON));
        ['clearanceHorizontal', 'clearanceVertical'].forEach(k => numeric(k, 0));
        numeric('sideLevels', 0, true);
        if (!['B0', 'B1', 'B2'].includes(p.baseType)) errors.push('Tipe alas tidak valid.');
        if (!['T0', 'T1', 'T2', 'T3'].includes(p.topType)) errors.push('Tipe atas tidak valid.');
        const t = p.boardThickness;
        const A = p.cornerWidth;
        const L = p.length + 2 * p.clearanceHorizontal + 2 * t;
        const W = p.width + 2 * p.clearanceHorizontal + 2 * t;
        const H = p.height + p.clearanceVertical;
        if (A <= t || L < 2 * A || W < 2 * A) errors.push('Papan siku tidak muat pada dimensi barang.');
        if (p.sideLevels || p.topType !== 'T0' || (p.baseType === 'B2' && p.bottomBattenCount > 0)) numeric('frameWidth', Number.EPSILON);
        const B = p.frameWidth;
        if (p.sideLevels && (L <= 2 * A || W <= 2 * A || p.sideLevels * B > H)) errors.push('Tulangan samping tidak muat.');
        if (p.topType !== 'T0') numeric('topReinforcementCount', 0, true);
        const topRotated = p.topDirection === 'Horizontal';
        const topL = topRotated ? W : L;
        const topW = topRotated ? L : W;
        if (['T1', 'T2'].includes(p.topType) && (topL < 2 * B || topW <= 2 * B)) errors.push('Rangka atas tidak muat.');
        if (p.topType === 'T2' && (p.topReinforcementCount * B > topL - 2 * B)) errors.push('Tulangan atas tidak muat.');
        if (p.topType === 'T3' && p.topReinforcementCount * B > topW) errors.push('Pengikat atas tidak muat.');
        if (p.baseType !== 'B0') {
            numeric('deckWidth', Number.EPSILON);
            numeric('maxDeckGap', 0);
            p.deckThickness = p.deckThickness ?? t;
            numeric('deckThickness', Number.EPSILON);
        }
        if (p.baseType === 'B2') {
            ['runnerThickness', 'runnerHeight'].forEach(k => numeric(k, Number.EPSILON));
            numeric('runnerCount', 2, true);
            numeric('bottomBattenCount', 0, true);
            p.battenWidth = p.battenWidth ?? B;
            p.battenThickness = p.battenThickness ?? t;
            if (p.bottomBattenCount) ['battenWidth', 'battenThickness'].forEach(k => numeric(k, Number.EPSILON));
            const runnerSpan = p.runnerDirection === 'Vertikal' ? L : W;
            const battenSpan = p.runnerDirection === 'Vertikal' ? W : L;
            if (p.runnerCount * p.runnerThickness >= runnerSpan) errors.push('Papan penyangga pallet tidak muat.');
            if (p.bottomBattenCount * p.battenWidth > battenSpan) errors.push('Pengikat bawah tidak muat.');
        }
        if (p.topType === 'T3') {
            p.topCoverThickness = p.topCoverThickness ?? t;
            p.topCoverWidth = p.topCoverWidth ?? B;
            ['topCoverThickness', 'topCoverWidth'].forEach(k => numeric(k, Number.EPSILON));
        }
        if (errors.length) return { status: 'INVALID', errors, parts: [], dimensions: null };

        const parts = [];
        const positions = (n, start, end) => Array.from({ length: n }, (_, i) => n === 1 ? (start + end) / 2 : start + (end - start) * i / (n - 1));
        const add = (group, name, cut, size, position, rotated = false, face = '') => {
            if (rotated) { size = [size[2], size[1], size[0]]; position = [position[2], position[1], position[0]]; }
            parts.push({ group, name, cut, size, position, face });
        };
        const bottomHeight = p.baseType === 'B0' ? 0 : p.deckThickness + (p.baseType === 'B2' ? p.runnerHeight + (p.bottomBattenCount ? p.battenThickness : 0) : 0);
        const topHeight = p.topType === 'T0' ? 0 : p.topType === 'T3' ? p.topCoverThickness + (p.topReinforcementCount ? t : 0) : t;
        let deckGapMm = null;
        let runnerGapMm = null;
        const warnings = [];

        if (p.baseType !== 'B0') {
            const rotated = p.deckDirection === 'Horizontal';
            const cross = rotated ? W : L;
            const span = rotated ? L : W;
            const count = Math.ceil((cross + p.maxDeckGap) / (p.deckWidth + p.maxDeckGap));
            const actualWidth = Math.min(p.deckWidth, cross / count);
            deckGapMm = count > 1 ? (cross - count * actualWidth) / (count - 1) : 0;
            if (count === 1 && actualWidth < cross) warnings.push('Satu papan alas menyisakan area tepi terbuka.');
            positions(count, -cross / 2 + actualWidth / 2, cross / 2 - actualWidth / 2).forEach(x => {
                add('bottom-deck', 'Papan alas', [span, actualWidth, p.deckThickness], [actualWidth, p.deckThickness, span], [x, -p.deckThickness / 2, 0], rotated);
            });
        }
        if (p.baseType === 'B2') {
            const rotated = p.runnerDirection === 'Vertikal';
            const span = rotated ? W : L;
            const cross = rotated ? L : W;
            runnerGapMm = (cross - p.runnerCount * p.runnerThickness) / (p.runnerCount - 1);
            positions(p.runnerCount, -cross / 2 + p.runnerThickness / 2, cross / 2 - p.runnerThickness / 2).forEach(z => {
                add('bottom-runner', 'Penyangga berdiri', [span, p.runnerHeight, p.runnerThickness], [span, p.runnerHeight, p.runnerThickness], [0, -p.deckThickness - p.runnerHeight / 2, z], rotated);
            });
            positions(p.bottomBattenCount, -span / 2 + p.battenWidth / 2, span / 2 - p.battenWidth / 2).forEach(x => {
                add('bottom-batten', 'Pengikat bawah', [cross, p.battenWidth, p.battenThickness], [p.battenWidth, p.battenThickness, cross], [x, -bottomHeight + p.battenThickness / 2, 0], rotated);
            });
        }
        [-1, 1].forEach(sx => [-1, 1].forEach(sz => {
            const face = sz === 1 ? 'Depan' : 'Belakang';
            add('corner', 'Siku P1', [H, A, t], [A, H, t], [sx * (L / 2 - A / 2), H / 2, sz * (W / 2 - t / 2)], false, face);
            add('corner', 'Siku P2', [H, A - t, t], [t, H, A - t], [sx * (L / 2 - t / 2), H / 2, sz * (W / 2 - t - (A - t) / 2)], false, sx === 1 ? 'Kanan' : 'Kiri');
        }));
        // Equal clear gaps between side levels, with all ribs inset between corners.
        for (let i = 0; i < p.sideLevels; i++) {
            const gap = (H - p.sideLevels * B) / (p.sideLevels + 1);
            const y = gap + B / 2 + i * (B + gap);
            [-1, 1].forEach(s => {
                add('side', 'Tulangan panjang', [L - 2 * A, B, t], [L - 2 * A, B, t], [0, y, s * (W / 2 - t / 2)], false, s === 1 ? 'Depan' : 'Belakang');
                add('side', 'Tulangan lebar', [W - 2 * A, B, t], [t, B, W - 2 * A], [s * (L / 2 - t / 2), y, 0], false, s === 1 ? 'Kanan' : 'Kiri');
            });
        }
        if (['T1', 'T2'].includes(p.topType)) {
            [-1, 1].forEach(s => {
                add('top-frame', 'Rangka panjang', [topL, B, t], [topL, t, B], [0, H + t / 2, s * (topW / 2 - B / 2)], topRotated);
                add('top-frame', 'Rangka lebar', [topW - 2 * B, B, t], [B, t, topW - 2 * B], [s * (topL / 2 - B / 2), H + t / 2, 0], topRotated);
            });
        }
        if (p.topType === 'T2') {
            const gap = (topL - 2 * B - p.topReinforcementCount * B) / (p.topReinforcementCount + 1);
            for (let i = 0; i < p.topReinforcementCount; i++) {
                const x = -topL / 2 + B + gap + B / 2 + i * (B + gap);
                add('top-rib', 'Tulangan atas', [topW - 2 * B, B, t], [B, t, topW - 2 * B], [x, H + t / 2, 0], topRotated);
            }
        }
        if (p.topType === 'T3') {
            const count = Math.ceil(topL / p.topCoverWidth);
            for (let i = 0; i < count; i++) {
                const width = Math.min(p.topCoverWidth, topL - i * p.topCoverWidth);
                add('top-cover', 'Penutup atas', [topW, width, p.topCoverThickness], [width, p.topCoverThickness, topW], [-topL / 2 + i * p.topCoverWidth + width / 2, H + p.topCoverThickness / 2, 0], topRotated);
            }
            positions(p.topReinforcementCount, -topW / 2 + B / 2, topW / 2 - B / 2).forEach(z => {
                add('top-rib', 'Pengikat atas', [topL, B, t], [topL, t, B], [0, H + p.topCoverThickness + t / 2, z], topRotated);
            });
        }
        return { status: 'VALID', errors: [], warnings, parts, baseType: p.baseType, topType: p.topType,
            dimensions: { length: L, width: W, bodyHeight: H, bottomHeight, topHeight, height: H + bottomHeight + topHeight },
            deckGapMm, runnerGapMm,
            summary: { totalPieces: parts.length,
                totalLengthM: parts.reduce((sum, part) => sum + part.cut[0] / 1000, 0),
                netAreaM2: parts.reduce((sum, part) => sum + part.cut[0] * part.cut[1] / 1e6, 0),
                netVolumeM3: parts.reduce((sum, part) => sum + part.cut[0] * part.cut[1] * part.cut[2] / 1e9, 0) } };
    }

    // Existing input names are retained so create/edit require no new DB fields.
    function fromConfiguration(c) {
        const upper = c.upperMaterial;
        const baseType = c.feetIncluded ? 'B2' : c.bottomCoverIncluded ? 'B1' : 'B0';
        const spacing = Number(c.topSpacing);
        const levels = c.upperIncluded && spacing > 0 ? Math.max(0, Math.ceil(c.height / spacing) - 1) : 0;
        const topSpan = c.topDirection === 'Horizontal' ? c.width : c.length;
        const topCount = c.upperIncluded && spacing > 0 ? Math.max(0, Math.ceil(topSpan / spacing) - 1) : 0;
        return {
            length: c.length, width: c.width, height: c.height,
            boardThickness: upper.thickness, cornerWidth: upper.width, frameWidth: upper.width,
            sideLevels: levels, baseType,
            topType: ({ 'Tanpa Atap': 'T0', 'Rangka Keliling': 'T1', 'Rangka + Tulangan': 'T2' })[c.topCoverType]
                || (c.topCoverIncluded ? 'T3' : c.upperIncluded ? (topCount ? 'T2' : 'T1') : 'T0'),
            topReinforcementCount: topCount,
            deckWidth: c.bottomCoverMaterial.width, deckThickness: c.bottomCoverMaterial.thickness,
            maxDeckGap: c.bottomCoverType === 'Papan Full' ? 0 : c.bottomGap,
            runnerHeight: c.feetMaterial.width, runnerThickness: c.feetMaterial.thickness,
            runnerCount: Math.max(2, Math.floor(c.length / 800) + 1),
            bottomBattenCount: c.bottomSupportIncluded && c.bottomSpacing > 0 ? Math.max(2, Math.ceil(c.length / c.bottomSpacing)) : 0,
            battenWidth: c.bottomSupportMaterial.width, battenThickness: c.bottomSupportMaterial.thickness,
            topCoverWidth: c.topCoverMaterial.width, topCoverThickness: c.topCoverMaterial.thickness,
            runnerDirection: c.runnerDirection, deckDirection: c.deckDirection, topDirection: c.topDirection
        };
    }
    root.KerangkaGeometry = { build, fromConfiguration };
})(typeof window === 'undefined' ? globalThis : window);
