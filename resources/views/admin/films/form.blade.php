@extends('admin.layouts.app')

@section('title', $film->name)

@section('content')
    <div class="mb-3">
        <a href="{{ route('admin.films.index') }}" class="btn btn-default">← К списку</a>
        <a href="{{ route('admin.films.edit', $film) }}" class="btn btn-info">Изменить</a>
        <a href="{{ route('admin.films.categories.index', $film) }}" class="btn btn-secondary">Жанры</a>
        <a href="{{ route('admin.reviews.index', ['film_id' => $film->id]) }}" class="btn btn-warning">Все отзывы</a>
        <a href="{{ route('admin.ratings.index', ['film_id' => $film->id]) }}" class="btn btn-warning">Все оценки</a>
        <form action="{{ route('admin.films.destroy', $film) }}" method="POST" class="d-inline"
              onsubmit="return confirm('Удалить фильм?')">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger">Удалить</button>
        </form>
    </div>

    <div class="row">
        <div class="col-md-4">
            <div class="card">
                <div class="card-body text-center">
                    @if ($film->link_img)
                        <img src="{{ $film->link_img }}" alt="Постер: {{ $film->name }}" class="img-fluid rounded">
                    @else
                        <div class="bg-light text-muted rounded py-5">
                            <i class="fas fa-film fa-3x mb-2"></i>
                            <div>Постер не добавлен</div>
                        </div>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title">Статистика</h3></div>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between">
                        <span>Средняя оценка</span>
                        <strong>{{ $stats['avg'] ? number_format($stats['avg'], 2) : '—' }}</strong>
                    </li>
                    <li class="list-group-item d-flex justify-content-between">
                        <span>Оценок</span>
                        <strong>{{ $stats['ratings_count'] }}</strong>
                    </li>
                    <li class="list-group-item d-flex justify-content-between">
                        <span>Отзывов (одобрено / всего)</span>
                        <strong>{{ $stats['approved_count'] }} / {{ $stats['reviews_count'] }}</strong>
                    </li>
                </ul>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card">
                <div class="card-header"><h3 class="card-title">О фильме</h3></div>
                <div class="card-body p-0">
                    <table class="table mb-0">
                        <tbody>
                            <tr>
                                <th style="width: 220px">Название</th>
                                <td>{{ $film->name }}</td>
                            </tr>
                            <tr>
                                <th>Страна</th>
                                <td>{{ $film->country->name ?? '—' }}</td>
                            </tr>
                            <tr>
                                <th>Жанры</th>
                                <td>
                                    @forelse ($film->categories as $category)
                                        <span class="badge badge-info">{{ $category->name }}</span>
                                    @empty
                                        —
                                    @endforelse
                                </td>
                            </tr>
                            <tr>
                                <th>Год выпуска</th>
                                <td>{{ $film->year_of_issue }}</td>
                            </tr>
                            <tr>
                                <th>Длительность</th>
                                <td>{{ intdiv($film->duration, 60) }} ч {{ $film->duration % 60 }} мин ({{ $film->duration }} мин)</td>
                            </tr>
                            <tr>
                                <th>Возрастное ограничение</th>
                                <td>{{ $film->age }}+</td>
                            </tr>
                            <tr>
                                <th>Кинопоиск</th>
                                <td>
                                    @if ($film->link_kinopoisk)
                                        <a href="{{ $film->link_kinopoisk }}" target="_blank" rel="noopener">{{ $film->link_kinopoisk }}</a>
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>Видео</th>
                                <td>
                                    <a href="{{ $film->link_video }}" target="_blank" rel="noopener">{{ $film->link_video }}</a>
                                </td>
                            </tr>
                            <tr>
                                <th>Добавлен</th>
                                <td>{{ $film->created_at->format('d.m.Y H:i') }}</td>
                            </tr>
                            <tr>
                                <th>Обновлён</th>
                                <td>{{ $film->updated_at->format('d.m.Y H:i') }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title">Описание</h3></div>
                <div class="card-body">
                    @if ($film->description)
                        {!! nl2br(e($film->description)) !!}
                    @else
                        <span class="text-muted">Описание не добавлено</span>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title">Последние отзывы</h3></div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Пользователь</th>
                                <th>Отзыв</th>
                                <th>Статус</th>
                                <th>Дата</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($reviews as $review)
                                <tr>
                                    <td>{{ $review->user->fio ?? '—' }}</td>
                                    <td>{{ \Illuminate\Support\Str::limit($review->message, 100) }}</td>
                                    <td>
                                        @if ($review->is_approved)
                                            <span class="badge badge-success">Одобрен</span>
                                        @else
                                            <span class="badge badge-warning">На модерации</span>
                                        @endif
                                    </td>
                                    <td>{{ $review->created_at->format('d.m.Y H:i') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center">Отзывов пока нет</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection