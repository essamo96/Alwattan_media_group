{{-- يظهر بعد اختيار فيديو محلي أو من مدير الملفات، لاختيار لقطة منه كغلاف. --}}
<div class="row mb-5 d-none" id="video-frame-picker">
    <label class="col-md-3 col-form-label">لقطة من الفيديو</label>
    <div class="col-md-6">
        <div class="border border-dashed border-gray-300 rounded p-4 bg-light">
            <video id="video-frame-source" class="w-100 rounded bg-dark" style="max-height: 280px;" playsinline preload="metadata" muted></video>
            <input type="range" id="video-frame-seek" class="form-range mt-3" min="0" max="1" step="0.1" value="0" disabled>
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-2">
                <span class="fs-8 text-muted" id="video-frame-time">0:00</span>
                <button type="button" class="btn btn-sm btn-light-primary" id="video-frame-use" disabled>
                    اعتماد هذه اللقطة كغلاف
                </button>
            </div>
            <div class="form-text mt-2">حرّك الشريط حتى اللحظة المناسبة ثم اعتمدها. إن لم تختر غلافاً، تُؤخذ لقطة تلقائياً من بداية الفيديو عند الحفظ وتظهر في السلايدر.</div>
        </div>
    </div>
</div>
