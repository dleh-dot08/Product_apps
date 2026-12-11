# Kerangka 3D

The Kerangka renderer follows `Packaging_Material_Calculation_Engine.md`:
eight corner boards joined at 90 degrees, inset horizontal side ribs, bases
B0/B1/B2 and tops T0/T1/T2/T3. Other packing types use the existing renderer.

## Existing form mapping

| Input | Geometry |
| --- | --- |
| Step 1 products and quantities | Products contained in one package; no multiplication of geometric dimensions |
| Length / width / height | Overall goods envelope in mm; wood thickness is added outside it |
| Penyanggah Atas material | Corner boards and frame/rib cross section |
| Jarak Penyanggah Atas | Side levels and top rib count; zero means no ribs |
| Penutup Bawah / gap / direction | Deck boards and maximum clear gap; full cover uses zero gap |
| Kaki Balok Include / material / direction | B2 runners standing on edge |
| Penyanggah Bawah / spacing / material | Optional flat battens below B2 runners |
| Penutup Atas | Open-top/frame modes or T3 full cover |

Construction presets appear inside the corresponding Area Bawah and Area Atas
panels. B0 hides bottom components, B1 shows the deck, and B2 also shows runners
and optional battens. Top cover controls appear only for a covered top. The
optional Inner Carton Box panel follows these construction areas.

The presets fill existing fields. Open top modes are stored in
`atas_penutup_status` as `Tanpa Atap`, `Rangka Keliling`, or `Rangka + Tulangan`.
These modes do not generate cladding rows in the existing calculator. They are
independent of the side-reinforcement Include setting. Old records with
`Tanpa Penutup` derive their top mode from support inclusion and spacing.

There are no clearance fields in the current form, so the adapter adds no
implicit clearance. The pure geometry function supports explicit clearances
for the reference specification tests. Board dimensions use selected master
materials; a preview without a material selection uses 15 x 80 mm frame boards,
15 x 100 mm deck boards, and 15 x 90 mm runners.

The model shows one package. Preview quantities are not multiplied by order
quantity. Visibility, exploded views, screenshots and print captures use the
same geometry. The pure geometry summary is for visualization checks; the
existing saved cost/BOM pipeline is not replaced with this geometric BOM.

## Verification

Run `node --test tests/kerangka-geometry.test.cjs` from `backend-admin`.
The reference input produces 640 x 440 x 945 mm, 33 boards, 17.360 m,
1.41220 square meters and 0.021183 cubic meters. Tests also check the twelve
base/top combinations, intersections, inactive components and invalid inputs.
