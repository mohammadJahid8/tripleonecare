@php
    $statePath = $getStatePath();
    $liveCameraPath = str_contains($statePath, '.')
        ? \Illuminate\Support\Str::beforeLast($statePath, '.') . '.live_camera'
        : 'live_camera';
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        wire:ignore
        x-data="{
            state: $wire.$entangle('{{ $statePath }}'),
            mode: $wire.$entangle('{{ $liveCameraPath }}'),
            streaming: false,
            stream: null,
            error: '',
            get cameraEnabled() { return this.mode === 'yes'; },
            get hasImage() { return !! this.state; },
            get previewSrc() {
                if (! this.state) return '';
                return String(this.state).startsWith('data:') ? this.state : ('/storage/' + this.state);
            },
            async startCamera() {
                this.error = '';
                if (! navigator.mediaDevices || ! navigator.mediaDevices.getUserMedia) {
                    this.error = 'Camera is not available in this browser. Use Browse instead.';
                    return;
                }
                try {
                    this.stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
                    this.streaming = true;
                    this.$nextTick(() => { if (this.$refs.video) this.$refs.video.srcObject = this.stream; });
                } catch (e) {
                    this.error = 'Could not open the camera (' + (e.name || e.message) + '). It needs camera permission and HTTPS. Use Browse instead.';
                }
            },
            takePhoto() {
                const v = this.$refs.video, c = this.$refs.canvas;
                const max = 1280;
                const scale = Math.min(1, max / Math.max(v.videoWidth || max, v.videoHeight || max));
                c.width = Math.round((v.videoWidth || max) * scale);
                c.height = Math.round((v.videoHeight || max) * scale);
                c.getContext('2d').drawImage(v, 0, 0, c.width, c.height);
                this.state = c.toDataURL('image/jpeg', 0.8);
                this.stopCamera();
            },
            fromFile(e) {
                const file = e.target.files[0];
                if (! file) return;
                const reader = new FileReader();
                reader.onload = () => { this.state = reader.result; };
                reader.readAsDataURL(file);
                e.target.value = '';
            },
            stopCamera() {
                if (this.stream) { this.stream.getTracks().forEach(t => t.stop()); this.stream = null; }
                this.streaming = false;
            },
            remove() { this.state = null; },
        }"
        class="space-y-2 rounded-xl border border-gray-200 p-3 dark:border-white/10"
    >
        <template x-if="hasImage && ! streaming">
            <img :src="previewSrc" alt="" class="max-h-48 rounded-lg" />
        </template>

        <div x-show="streaming" x-cloak>
            <video x-ref="video" autoplay playsinline muted class="max-h-48 w-full rounded-lg bg-black"></video>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" x-show="cameraEnabled && ! streaming" @click="startCamera()"
                class="inline-flex items-center gap-1 rounded-lg bg-primary-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-primary-500">
                Open camera
            </button>
            <button type="button" x-show="streaming" @click="takePhoto()"
                class="inline-flex items-center gap-1 rounded-lg bg-primary-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-primary-500">
                Capture
            </button>
            <button type="button" x-show="streaming" @click="stopCamera()"
                class="inline-flex items-center gap-1 rounded-lg bg-gray-100 px-3 py-1.5 text-sm font-medium text-gray-700 dark:bg-white/10 dark:text-gray-200">
                Cancel
            </button>
            <label class="inline-flex cursor-pointer items-center gap-1 rounded-lg bg-gray-100 px-3 py-1.5 text-sm font-medium text-gray-700 dark:bg-white/10 dark:text-gray-200">
                Browse
                <input type="file" accept="image/*" class="hidden" @change="fromFile($event)" />
            </label>
            <button type="button" x-show="hasImage && ! streaming" @click="remove()"
                class="inline-flex items-center gap-1 rounded-lg bg-gray-100 px-3 py-1.5 text-sm font-medium text-danger-600 dark:bg-white/10">
                Remove
            </button>
        </div>

        <p x-show="error" x-text="error" x-cloak class="text-sm text-danger-600 dark:text-danger-400"></p>
        <canvas x-ref="canvas" class="hidden"></canvas>
    </div>
</x-dynamic-component>
