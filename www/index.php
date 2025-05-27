<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Video List</title>
    <style>
        .video-card {
            border: 1px solid #ccc;
            padding: 12px;
            margin-bottom: 20px;
            max-width: 640px;
        }
        .video-link {
            color: blue;
            text-decoration: underline;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <h1>Video Library</h1>
    <a href="logout.php">logout</a>
    <div id="videoContainer">Loading videos...</div>
    <script>
    fetch('get_videos.php')
        .then(response => response.json())
        .then(videos => {
            const container = document.getElementById('videoContainer');
            container.innerHTML = ''; // Clear loading text

            videos.forEach(video => {
                const div = document.createElement('div');
                div.className = 'video-card';

                div.innerHTML = `
                    <h2><<a href="video.php?videoId=${encodeURIComponent(video.videoId)}" class="video-link">${escapeHTML(video.title)}</a></h2>
                    <video width="600" controls>
                        <source src="${escapeHTML(video.video_link)}" type="video/mp4">
                        Your browser does not support the video tag.
                    </video>
                    <p>${escapeHTML(video.description)}</p>
                    <small>Uploaded at: ${escapeHTML(video.created_at)}</small>
                `;

                container.appendChild(div);
            });
        });

    function escapeHTML(str) {
        const div = document.createElement('div');
        div.innerText = str;
        return div.innerHTML;
    }
    </script>
</body>
</html>
