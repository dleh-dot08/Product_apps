        const kerangkaMaterials = @json(isset($materials) ? $materials : []);
        const savedKerangkaTop = @json($calculation->atas_penutup_status ?? 'Tanpa Penutup');

        function kerangkaConfiguration() {
            const editing = document.getElementById('productSetupModal')?.classList.contains('show');
            const read = (name, modalId, fallback = '') => {
                const el = editing ? document.getElementById(modalId) : document.querySelector(`[name="${name}"]`);
                return el?.value ?? fallback;
            };
            const included = val => ['1', 'include', 'ya'].includes(String(val).toLowerCase());
            const covered = val => !['', 'Tanpa Penutup', 'Tidak makai penutup', 'Tidak Pakai Papan', 'Exclude', 'Tanpa Atap', 'Rangka Keliling', 'Rangka + Tulangan'].includes(val);
            const material = (name, modalId, section, part, fallback) => {
                const code = read(name, modalId);
                const master = Object.values(kerangkaMaterials).find(m => String(m.code ?? m.kode ?? m.id) === String(code));
                const saved = !editing && activeDetails.find(d => d.section === section && d.part_name === part);
                return { thickness: Number(master?.thickness ?? master?.tebal ?? saved?.calculated_thickness ?? fallback.thickness),
                    width: Number(master?.width ?? master?.lebar ?? saved?.calculated_width ?? fallback.width) };
            };
            const upperMaterial = material('atas_penyangga_material', 's2_pa_material', 'Penyangga', 'Atas', { thickness: 15, width: 80 });
            const bottomType = read('bawah_penutup_tipe', 's2_ptb_status', 'Tanpa Penutup');
            const topType = editing ? read('atas_penutup_tipe', 's2_pta_status', 'Tanpa Penutup') : savedKerangkaTop;
            return KerangkaGeometry.fromConfiguration({
                length: Number(read('length', 's2_length')), width: Number(read('width', 's2_width')), height: Number(read('height', 's2_height')),
                upperMaterial,
                upperIncluded: included(read('atas_penyangga_include', 's2_pa_status')),
                topSpacing: Number(read('jarak_penyanggah_atas', 's2_jarak_atas', 300)),
                bottomSpacing: Number(read('jarak_penyanggah_bawah', 's2_jarak_bawah', 300)),
                topDirection: covered(topType) ? read('atas_penutup_arah', 's2_pta_arah', 'Vertikal')
                    : read('atas_penyangga_arah', 's2_pa_arah', 'Vertikal'),
                topCoverIncluded: covered(topType), topCoverType: topType,
                topCoverMaterial: material('atas_penutup_material', 's2_pta_material', 'Penutup', 'Atas', upperMaterial),
                bottomCoverIncluded: covered(bottomType), bottomCoverType: bottomType,
                bottomCoverMaterial: material('bawah_penutup_material', 's2_ptb_material', 'Bawah', 'Penutup', { thickness: 15, width: 100 }),
                bottomGap: Number(read('gap_bawah', 's2_gap_bawah', 0)),
                deckDirection: read('bawah_penutup_arah', 's2_ptb_arah', 'Vertikal'),
                feetIncluded: included(read('include_pallet_base', 's2_kb_status')),
                feetMaterial: material('bawah_kakibalok_material', 's2_kb_material', 'Bawah', 'Kaki Balok', { thickness: 15, width: 90 }),
                runnerDirection: read('bawah_kakibalok_arah', 's2_kb_arah', 'Horizontal'),
                bottomSupportIncluded: included(read('bawah_penyangga_include', 's2_pb_status')),
                bottomSupportMaterial: material('bawah_penyangga_material', 's2_pb_material', 'Bawah', 'Penyangga', upperMaterial)
            });
        }

        function drawKerangkaCrate(resetCamera = false) {
            const result = KerangkaGeometry.build(kerangkaConfiguration());
            window.kerangkaPreview = result;
            const caption = document.getElementById('kerangka-model-status');
            caption.hidden = false;
            if (result.status !== 'VALID') {
                caption.textContent = result.errors.join(' ');
                caption.classList.add('text-danger');
                return;
            }
            caption.classList.remove('text-danger');
            const { length, width, height, bodyHeight, bottomHeight, topHeight } = result.dimensions;
            caption.textContent = `Kerangka ${result.baseType} / ${result.topType} | Dimensi luar ${Math.round(length)} x ${Math.round(width)} x ${Math.round(height)} mm. ${result.warnings.join(' ')}`;
            const groups = {
                corner: 'penyangga-atas', side: 'penyangga-atas', 'top-frame': 'penyangga-atas', 'top-rib': 'penyangga-atas',
                'top-cover': 'penutup-atas', 'bottom-deck': 'penutup-bawah', 'bottom-runner': 'kakibalok', 'bottom-batten': 'penyangga-bawah'
            };
            [...new Set(Object.values(groups))].forEach(id => {
                const exists = result.parts.some(p => groups[p.group] === id);
                ['vis-toggle-', 'vis-exp-'].forEach(prefix => {
                    const label = document.querySelector(`label[for="${prefix + id}"]`);
                    if (label) label.style.display = exists ? '' : 'none';
                });
            });
            result.parts.forEach(part => {
                const group = groups[part.group];
                const material = part.group.includes('deck') || part.group === 'top-cover' ? coverMaterial : frameMaterial;
                const mesh = addBeam(new THREE.Vector3(...part.size.map(n => n / 1000)), new THREE.Vector3(...part.position.map(n => n / 1000)), material, part.name);
                // Override the legacy print-name rules with construction groups.
                mesh.position.set(...part.position.map(n => n / 1000));
                mesh.visible = document.getElementById('vis-toggle-' + group)?.checked !== false;
                const step = Number(window.printSequenceStep) || 0;
                const sideStage = ['Kanan', 'Kiri'].includes(part.face) ? 5 : 3;
                const stage = part.group.startsWith('bottom-') ? (part.group === 'bottom-deck' ? 2 : 1)
                    : part.group === 'top-cover' ? 8 : part.group.startsWith('top-') ? 7 : sideStage;
                if (step && step < stage) mesh.visible = false;
                const exploded = document.getElementById('vis-exp-' + group)?.checked || step === 9 || (step === stage && [1, 2, 3, 5, 7, 8].includes(stage));
                if (exploded) {
                    const distance = Math.max(length, width, height) / 1000 * 0.18;
                    if (part.group.startsWith('bottom-')) mesh.position.y -= distance * ({ 'bottom-deck': 1, 'bottom-runner': 2, 'bottom-batten': 3 }[part.group]);
                    else if (part.group.startsWith('top-')) mesh.position.y += distance * (part.group === 'top-cover' ? 2 : 1);
                    else if (part.face === 'Depan') mesh.position.z += distance;
                    else if (part.face === 'Belakang') mesh.position.z -= distance;
                    else mesh.position.x += part.face === 'Kanan' ? distance : -distance;
                }
            });
            currentMaxDimension = Math.max(length, width, height) / 1000;
            addDimensions(length / 1000, width / 1000, height / 1000, 0.015);
            dimensionGroup.position.y = -bottomHeight / 1000;
            dimensionGroup.visible = dimensionsVisible;
            if (ground) ground.position.y = -bottomHeight / 1000 - 0.025;
            if (grid) grid.position.y = -bottomHeight / 1000 - 0.002;
            if (resetCamera) {
                setCameraView(currentView);
                controls.target.y = (bodyHeight + topHeight - bottomHeight) / 2000;
                controls.update();
            }
        }
