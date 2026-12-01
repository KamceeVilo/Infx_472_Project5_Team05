(() => {
    // Respect OS "reduce motion" preference
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    const canvas = document.createElement('canvas');
    canvas.id = 'matrix-bg';
    canvas.setAttribute('aria-hidden', 'true');
    document.body.prepend(canvas);

    const ctx = canvas.getContext('2d');
    const chars = 'アイウエオカキクケコサシスセソタチツテト0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ$#@%';
    const fontSize = 16;

    let columns = 0;
    let drops = [];

    function resize() {
        canvas.width = window.innerWidth;
        canvas.height = window.innerHeight;
        columns = Math.floor(canvas.width / fontSize);

        // Start drops at random heights so the screen isn't blank on load
        drops = Array.from({ length: columns }, () =>
            Math.floor(Math.random() * (canvas.height / fontSize))
        );
    }

    resize();
    window.addEventListener('resize', resize);

    let lastFrame = 0;
    const frameInterval = 50; // ~20 FPS for classic terminal cadence & low CPU

    function draw(timestamp) {
        requestAnimationFrame(draw);

        if (timestamp - lastFrame < frameInterval) return;
        lastFrame = timestamp;

        // Translucent dark fill creates the fading trail
        ctx.fillStyle = 'rgba(5, 5, 5, 0.08)';
        ctx.fillRect(0, 0, canvas.width, canvas.height);

        ctx.font = `${fontSize}px "Courier New", Courier, monospace`;

        for (let i = 0; i < drops.length; i++) {
            const char = chars[Math.floor(Math.random() * chars.length)];
            const x = i * fontSize;
            const y = drops[i] * fontSize;

            // Occasional bright leading character, otherwise theme green
            ctx.fillStyle = Math.random() > 0.92 ? '#ccffcc' : '#00ff00';
            ctx.fillText(char, x, y);

            if (y > canvas.height && Math.random() > 0.975) {
                drops[i] = 0;
            } else {
                drops[i]++;
            }
        }
    }

    requestAnimationFrame(draw);
})();