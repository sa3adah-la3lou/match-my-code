@extends('layouts.app')

@section('title', '📝 اختبار الشخصية')

@section('content')
<div class="col-md-10 offset-md-1" dir="rtl">
    <div class="card shadow p-4 bg-white">
        <h3 class="text-center mb-4">🧩 اختبار الشخصية</h3>
        <p class="text-muted text-center mb-4">
            أجب عن الأسئلة التالية بصدق، حتى نتمكن من تحليل شخصيتك واقتراح مشاريع مناسبة لك 🚀
        </p>

        <form action="{{ route('tests.store') }}" method="POST">
            @csrf

            @foreach($questions as $qIndex => $q)
                <div class="card mb-4 shadow-sm border-0">
                    <div class="card-body">
                        <h5 class="fw-bold mb-3">
                            {{ $qIndex + 1 }}. {{ $q->text }}
                        </h5>

                        <div class="row">
                            @foreach($q->options as $opt)
                                <div class="col-md-6 mb-2">
                                    <div class="form-check p-3 border rounded shadow-sm h-100">
                                        <input 
                                            class="form-check-input" 
                                            type="radio" 
                                            name="answers[{{ $q->id }}]" 
                                            id="option{{ $opt->id }}" 
                                            value="{{ $opt->id }}" 
                                            required
                                        >
                                        <label class="form-check-label d-block" for="option{{ $opt->id }}">
                                            {{ $opt->option_text }}
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endforeach

            <div class="text-center">
                <button type="submit" class="btn btn-lg btn-success px-5">
                    ✅ إنهاء الاختبار
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
