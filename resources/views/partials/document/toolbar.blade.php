{{-- Print / save-as-image / send-to-customer bar. Needs: $hint, $isOwner, $waNumber, $waText, $customerName, $docLabel. --}}
    <div class="toolbar">
        <span class="hint"><i class="bi bi-shield-check"></i> {{ $hint }}</span>
        <div class="toolbar-actions">
            <button type="button" class="btn" onclick="window.print()"><i class="bi bi-printer"></i> <span class="lbl">طباعة / PDF</span></button>
            <button type="button" class="btn" id="downloadImage"><i class="bi bi-image"></i> <span class="lbl">حفظ كصورة</span></button>
            <button type="button" class="btn btn-primary" id="shareImage"><i class="bi bi-share"></i> {{ $isOwner ? 'ابعت للعميل كصورة' : 'مشاركة كصورة' }}</button>
        </div>
    </div>

    @if($isOwner)
        <div class="send-panel" id="sendPanel" hidden>
            <div class="send-preview"><img id="sendPreview" alt="{{ $docLabel }}"></div>
            <div class="send-body">
                <div class="send-title"><i class="bi bi-check-circle-fill"></i> {{ $docLabel }} جاهزة</div>
                <ol class="send-steps">
                    <li>الصورة اتحفظت على جهازك<span id="copiedNote" hidden> واتنسخت كمان، فتقدر تعمل لصق (Ctrl+V) في الشات على طول</span>.</li>
                    @if($waNumber)
                        <li>افتح شات <strong>{{ $customerName }}</strong> على واتساب وابعتله الصورة.</li>
                    @else
                        <li>العميل ده مفيش ليه رقم تليفون، ابعتله الصورة بالطريقة اللي تناسبك.</li>
                    @endif
                </ol>
                <div class="send-actions">
                    @if($waNumber)
                        <a class="btn btn-wa" target="_blank" rel="noopener" href="https://wa.me/{{ $waNumber }}?text={{ rawurlencode($waText) }}"><i class="bi bi-whatsapp"></i> افتح شات العميل</a>
                    @endif
                    <button type="button" class="btn" id="sendClose">إغلاق</button>
                </div>
            </div>
        </div>
    @endif

