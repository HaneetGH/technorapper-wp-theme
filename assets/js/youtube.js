(function () {
  var shelf = document.querySelector('.yt-shelf');
  if (!shelf) {
    return;
  }

  shelf.addEventListener('error', function (event) {
    var img = event.target;
    if (!img || img.tagName !== 'IMG') {
      return;
    }
    var fallback = img.getAttribute('data-yt-fallback');
    if (!fallback || img.getAttribute('src') === fallback) {
      return;
    }
    img.setAttribute('src', fallback);
  }, true);

  shelf.addEventListener('click', function (event) {
    var link = event.target.closest('[data-yt-id]');
    if (!link || !shelf.contains(link)) {
      return;
    }
    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) {
      return;
    }
    var id = link.getAttribute('data-yt-id') || '';
    if (!/^[A-Za-z0-9_-]{11}$/.test(id)) {
      return;
    }
    event.preventDefault();
    var frame = document.createElement('iframe');
    frame.className = 'yt-frame';
    frame.src = 'https://www.youtube-nocookie.com/embed/' + id + '?autoplay=1&rel=0&playsinline=1';
    frame.title = link.getAttribute('data-yt-title') || 'YouTube video';
    frame.setAttribute('allow', 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share');
    frame.setAttribute('allowfullscreen', '');
    frame.setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
    frame.tabIndex = 0;
    link.replaceWith(frame);
    frame.focus();
  });
}());
