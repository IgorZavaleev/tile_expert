<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Image Scraper</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }

        body {
            font-family: Arial, sans-serif;
            background: #f0f2f5;
            margin: 0;
            padding: 24px;
            color: #222;
        }

        h1 { margin: 0 0 20px; font-size: 1.4rem; }

        form {
            background: #fff;
            padding: 20px 24px;
            border-radius: 8px;
            box-shadow: 0 1px 4px rgba(0,0,0,.12);
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px 20px;
            max-width: 700px;
        }

        .full { grid-column: 1 / -1; }

        label { display: flex; flex-direction: column; gap: 4px; font-size: .9rem; }

        input[type=text], input[type=number] {
            padding: 8px 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: .95rem;
        }

        button[type=submit] {
            grid-column: 1 / -1;
            padding: 10px;
            background: #3b82f6;
            color: #fff;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            cursor: pointer;
            transition: background .2s;
        }
        button[type=submit]:hover { background: #2563eb; }
        button[type=submit]:disabled { background: #93c5fd; cursor: default; }

        #status {
            margin: 14px 0 0;
            min-height: 20px;
            font-size: .9rem;
            color: #555;
            max-width: 700px;
        }
        #status.error { color: #dc2626; }

        #gallery {
            margin-top: 24px;
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }

        .img-card {
            width: 200px;
            height: 200px;
            border-radius: 6px;
            overflow: hidden;
            box-shadow: 0 1px 4px rgba(0,0,0,.15);
            background: #ddd;
        }

        .img-card img {
            width: 200px;
            height: 200px;
            object-fit: cover;
            display: block;
        }
    </style>
</head>
<body>

<h1>Загрузка изображений со страницы</h1>

<form id="scrapeForm">
    <label class="full">
        URL страницы
        <input type="text" name="url" placeholder="https://example.com" required>
    </label>
    <label>
        Мин. ширина (px)
        <input type="number" name="min_width" value="100" min="1">
    </label>
    <label>
        Мин. высота (px)
        <input type="number" name="min_height" value="100" min="1">
    </label>
    <label class="full">
        Текст на изображении
        <input type="text" name="text" placeholder="Например: tile-expert.ru">
    </label>
    <button type="submit">Загрузить изображения</button>
</form>

<div id="status"></div>
<div id="gallery"></div>

<script>
    const form    = document.getElementById('scrapeForm');
    const status  = document.getElementById('status');
    const gallery = document.getElementById('gallery');
    const btn     = form.querySelector('button[type=submit]');

    function renderImages(paths) {
        paths.forEach(src => {
            const card = document.createElement('div');
            card.className = 'img-card';
            const img = document.createElement('img');
            img.src = src;
            img.alt = '';
            img.loading = 'lazy';
            card.appendChild(img);
            gallery.prepend(card);
        });
    }

    function setStatus(msg, isError = false) {
        status.textContent = msg;
        status.className = isError ? 'error' : '';
    }

    // Load previously saved images on page start
    fetch('/api/images')
        .then(r => r.json())
        .then(data => {
            if (data.success && data.images.length) {
                renderImages(data.images.slice().reverse());
            }
        })
        .catch(() => {});

    form.addEventListener('submit', async (e) => {
        e.preventDefault();

        btn.disabled = true;
        setStatus('Обрабатываем страницу…');
        gallery.innerHTML = '';

        const body = new FormData(form);

        try {
            const response = await fetch('/api/images', { method: 'POST', body });
            const data = await response.json();

            if (!data.success) {
                setStatus(data.error || 'Произошла ошибка.', true);
                return;
            }

            if (data.images.length === 0) {
                setStatus(data.message || 'Подходящих изображений не найдено.');
                return;
            }

            setStatus(`Загружено изображений: ${data.images.length}`);
            renderImages(data.images.slice().reverse());

        } catch (err) {
            setStatus(err.message || 'Неизвестная ошибка.', true);
        } finally {
            btn.disabled = false;
        }
    });
</script>

</body>
</html>
