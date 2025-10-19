@extends('layouts.admin')

@section('title', $mode === 'create' ? 'إضافة سؤال' : 'تعديل سؤال')

@section('content')
    <h2>{{ $mode === 'create' ? '➕ إضافة سؤال' : '✏️ تعديل سؤال' }}</h2>

    @if(session('ok'))
        <div class="alert alert-success">{{ session('ok') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ $mode === 'create' ? route('admin.questions.store') : route('admin.questions.update', $question) }}"
          method="POST" class="card card-body shadow-sm">
        @csrf
        @if($mode === 'edit') @method('PUT') @endif

        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label">نص السؤال</label>
                <textarea name="text" class="form-control" rows="2" required>{{ old('text', $question->text) }}</textarea>
            </div>

            <div class="col-md-2">
                <label class="form-label">ترتيب العرض</label>
                <input type="number" name="order_index" class="form-control"
                       value="{{ old('order_index', $question->order_index ?? 0) }}" min="0">
            </div>

            <div hidden class="col-md-2">
                <label class="form-label">ID الاختبار (اختياري)</label>
                <input type="number" name="test_id" class="form-control"
                       value=1 min="0">
            </div>
        </div>

        <hr>

        <h5 class="mb-3">الخيارات</h5>

        <div id="options-wrapper">
            @php
                $oldOptions = collect(old('options', $options->toArray() ?: []));
            @endphp

            @if($oldOptions->isEmpty())
                {{-- خيار افتراضي واحد عند الإنشاء --}}
                @php $oldOptions = collect([['id' => null, 'option_text' => '', 'order_index' => 0, 'is_selected' => false, 'weights' => []]]); @endphp
            @endif

            @foreach($oldOptions as $i => $opt)
                <div class="border rounded p-3 mb-3 option-item">
                    @if(!empty($opt['id']))
                        <input type="hidden" name="options[{{ $i }}][id]" value="{{ $opt['id'] }}">
                    @endif

                    <div class="row g-3">
                        <div class="col-md-7">
                            <label class="form-label">نص الخيار</label>
                            <input type="text" name="options[{{ $i }}][option_text]" class="form-control"
                                   value="{{ $opt['option_text'] ?? '' }}" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">ترتيب</label>
                            <input type="number" name="options[{{ $i }}][order_index]" class="form-control"
                                   value="{{ $opt['order_index'] ?? $i }}" min="0">
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                        </div>
                    </div>
                    @php
                    // جلب اللائحة من config
                    $traitCodes = config('traits.codes', ['ANL','IMP','EXP','CRE','ORG','COL','ARC']);
                    @endphp

                    <div class="mt-3">
                    <label class="form-label">الأوزان لكل شخصية</label>
                    <div class="row g-2">
                        @foreach($traitCodes as $code)
                        @php
                            // قراءة القيمة القديمة (old) أو من بيانات الخيار عند التعديل
                            $val = old("options.$i.weights.$code", $opt['weights'][$code] ?? 0);
                        @endphp
                        <div class="col-md-3">
                            <div class="input-group">
                            <span class="input-group-text">{{ $code }}</span>
                            <input type="number" step="0.01" class="form-control"
                                    name="options[{{ $i }}][weights][{{ $code }}]"
                                    value="{{ $val }}" placeholder="0">
                            <span class="input-group-text">وزن</span>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    <small class="text-muted">ضعي أوزانًا رقمية. (مثلاً 0–5 أو نسب % حسب تصميمك)</small>
                    </div>


                    <div class="mt-3 text-end">
                        <button type="button" class="btn btn-outline-danger btn-sm" onclick="removeOption(this)">حذف الخيار</button>
                    </div>
                </div>
            @endforeach
        </div>

        <button type="button" class="btn btn-outline-primary" onclick="addOption()">➕ إضافة خيار</button>

        <div class="mt-4">
            <button class="btn btn-success">{{ $mode === 'create' ? 'حفظ' : 'تحديث' }}</button>
            <a href="{{ route('admin.questions.index') }}" class="btn btn-secondary">رجوع</a>
        </div>
    </form>

    {{-- قالب JS لإضافة خيار جديد ديناميكياً --}}
    <template id="option-template">
        <div class="border rounded p-3 mb-3 option-item">
            <div class="row g-3">
                <div class="col-md-7">
                    <label class="form-label">نص الخيار</label>
                    <input type="text" name="__NAME__[option_text]" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">ترتيب</label>
                    <input type="number" name="__NAME__[order_index]" class="form-control" value="0" min="0">
                </div>
            </div>

            <div class="mt-3">
                <label class="form-label">الأوزان لكل شخصية</label>
                <div class="row g-2">
                    @foreach($traitCodes as $code)
                        <div class="col-md-3">
                            <div class="input-group">
                                <span class="input-group-text">{{ $code }}</span>
                                <input type="number" step="1" class="form-control" name="__NAME__[weights][{{ $code }}]" placeholder="0">
                                <span class="input-group-text">وزن</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="mt-3 text-end">
                <button type="button" class="btn btn-outline-danger btn-sm" onclick="removeOption(this)">حذف الخيار</button>
            </div>
        </div>
    </template>

@endsection

@section('scripts')
<script>
    function addOption() {
        const wrapper = document.getElementById('options-wrapper');
        const tpl = document.getElementById('option-template').innerHTML;
        const index = wrapper.querySelectorAll('.option-item').length;
        const html = tpl.replaceAll('__NAME__', `options[${index}]`);
        const div = document.createElement('div');
        div.innerHTML = html.trim();
        wrapper.appendChild(div.firstElementChild);
    }

    function removeOption(btn) {
        const item = btn.closest('.option-item');
        item.remove();
        // ملاحظة: ما نعيد ترقيم الأسماء، Laravel رح يستقبلها كمصفوفة sparse بدون مشاكل
    }
</script>
@endsection
