@php
    $currentImage = ! empty($imagePath) ? asset('storage/' . $imagePath) : null;

    $ratios = [
        '16:9' => '16:9 Lanskap',
        '4:3'  => '4:3 Lanskap',
        '1:1'  => '1:1 Persegi',
        '4:5'  => '4:5 Potret',
        '3:4'  => '3:4 Potret',
        '9:16' => '9:16 Potret',
    ];

    $currentRatio = array_key_exists($imageRatio ?? '16:9', $ratios) ? ($imageRatio ?? '16:9') : '16:9';
@endphp

<div x-data="bannerCropper({ initial: @js($currentImage), initialRatio: @js($currentRatio) })" class="space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <label for="image" class="form-label !mb-0">Gambar Banner</label>
        <span class="rounded-md bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-[#17664e]">Ukuran hasil crop menyesuaikan rasio</span>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Rasio</span>
        @foreach($ratios as $value => $label)
            <button type="button" @click="setRatio" data-ratio="{{ $value }}"
                class="rounded-lg border px-3 py-1.5 text-[11px] font-bold transition"
                :class="ratio === @js($value) ? 'border-[#17664e] bg-[#17664e] text-white' : 'border-slate-200 bg-white text-slate-500 hover:border-[#17664e] hover:text-[#17664e]'">
                {{ $label }}
            </button>
        @endforeach
        <input type="hidden" name="image_ratio" :value="ratio">
    </div>

    <div class="grid gap-3 sm:grid-cols-[1fr_9rem]">
        <div class="relative overflow-hidden rounded-xl border border-slate-200 bg-slate-100">
            <div x-show="hasNoImage" class="flex h-64 items-center justify-center px-4 text-center text-[11px] text-slate-400 sm:h-72">
                Pilih gambar untuk mulai memotong.
            </div>
            <div x-show="src" x-cloak class="h-64 w-full sm:h-72">
                <img x-ref="image" :src="src" alt="Pratinjau crop" class="block max-w-full">
            </div>
        </div>

        <div class="flex flex-col gap-2">
            <label class="btn btn-secondary cursor-pointer !rounded-xl !text-[11px]">
                <input type="file" name="image" id="image" accept=".jpg,.jpeg,.png,.webp"
                    class="hidden" x-ref="file" @change="pick">
                Pilih gambar
            </label>
            <button type="button" class="btn btn-secondary !rounded-xl !text-[11px]"
                x-show="ready" x-cloak @click="resetCrop">Reset area</button>
            <p class="text-[10px] leading-relaxed text-slate-400">
                Geser dan atur area crop. Hasil disimpan <span x-text="outputLabel"></span> px.
            </p>
        </div>
    </div>

    <input type="hidden" name="image_cropped" x-ref="output" value="">

    @error('image')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
    @error('image_cropped')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
    @error('image_ratio')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
</div>

@push('styles')
<style nonce="{{ Vite::cspNonce() }}">
    .cropper-container { max-height: 288px; }
</style>
@endpush

@push('scripts')
<script nonce="{{ Vite::cspNonce() }}">
    window.bannerCropper = window.bannerCropper || function (options) {
        return {
            src: options.initial || null,
            ratio: options.initialRatio || '16:9',
            sizes: {
                '16:9': { width: 1280, height: 720 },
                '4:3':  { width: 1280, height: 960 },
                '1:1':  { width: 1080, height: 1080 },
                '4:5':  { width: 1080, height: 1350 },
                '3:4':  { width: 1080, height: 1440 },
                '9:16': { width: 720, height: 1280 },
            },
            cropper: null,
            ready: false,
            dirty: false,
            form: null,

            get hasNoImage() {
                return !this.src;
            },

            init() {
                this.form = this.$el.closest('form');
                if (this.form) {
                    this.form.addEventListener('submit', () => this.prepareOutput());
                }
                if (this.src) {
                    this.$nextTick(() => this.attach());
                }
            },

            get outputLabel() {
                const size = this.outputSize();

                return size.width + ' × ' + size.height;
            },

            aspect() {
                const [width, height] = this.ratio.split(':').map(Number);

                return (width > 0 && height > 0) ? width / height : 16 / 9;
            },

            outputSize() {
                return this.sizes[this.ratio] || this.sizes['16:9'];
            },

            attach() {
                const image = this.$refs.image;
                if (!image) return;
                if (image.complete && image.naturalWidth > 0) {
                    this.mount();
                } else {
                    image.onload = () => this.mount();
                }
            },

            mount() {
                if (typeof Cropper === 'undefined') return;

                if (this.cropper) {
                    this.cropper.destroy();
                    this.cropper = null;
                }

                const image = this.$refs.image;
                if (!image) return;

                this.cropper = new Cropper(image, {
                    aspectRatio: this.aspect(),
                    viewMode: 1,
                    autoCropArea: 1,
                    background: false,
                    responsive: true,
                    guides: true,
                    cropBoxMovable: true,
                    cropBoxResizable: true,
                    toggleDragModeOnDblclick: false,
                });

                this.cropper.addEventListener('cropend', () => {
                    this.dirty = true;
                });

                this.ready = true;
            },

            setRatio(event) {
                const value = event.currentTarget.dataset.ratio;
                if (this.ratio === value) return;

                this.ratio = value;
                this.dirty = true;

                if (this.cropper) {
                    this.mount();
                }
            },

            pick(event) {
                const file = event.target.files && event.target.files[0];
                if (!file) return;

                const reader = new FileReader();
                reader.onload = (e) => {
                    this.dirty = true;
                    this.src = e.target.result;
                    this.$nextTick(() => this.attach());
                };
                reader.readAsDataURL(file);
            },

            resetCrop() {
                if (!this.cropper) return;
                this.cropper.reset();
                this.dirty = true;
            },

            prepareOutput() {
                if (!this.dirty || !this.cropper) return;

                const size = this.outputSize();
                const canvas = this.cropper.getCroppedCanvas({
                    width: size.width,
                    height: size.height,
                    imageSmoothingEnabled: true,
                    imageSmoothingQuality: 'high',
                    fillColor: '#ffffff',
                });

                if (!canvas) return;

                this.$refs.output.value = canvas.toDataURL('image/jpeg', 0.9);
            },
        };
    };
</script>
@endpush
