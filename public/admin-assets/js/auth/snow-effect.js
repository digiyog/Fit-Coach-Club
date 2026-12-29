(function () {
    'use strict';

    if (window.__fccSnowInitialized) {
        return;
    }

    var prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReducedMotion) {
        return;
    }

    window.__fccSnowInitialized = true;

    function detectBodyVariant() {
        if (document.body && document.body.getAttribute('data-snow-variant')) {
            return document.body.getAttribute('data-snow-variant');
        }

        if (!document.body || !window.getComputedStyle) {
            return 'light';
        }

        var bg = window.getComputedStyle(document.body).backgroundColor || '';
        var match = bg.match(/rgba?\((\d+),\s*(\d+),\s*(\d+)(?:,\s*([0-9.]+))?\)/);
        if (!match) {
            return 'light';
        }

        var alpha = match[4] !== undefined ? parseFloat(match[4]) : 1;
        if (alpha < 0.1) {
            return 'light';
        }

        var r = parseInt(match[1], 10);
        var g = parseInt(match[2], 10);
        var b = parseInt(match[3], 10);
        var luminance = (0.299 * r + 0.587 * g + 0.114 * b) / 255;

        return luminance < 0.5 ? 'dark' : 'light';
    }

    function getOptions(variant, isGlobal) {
        if (variant === 'dark') {
            return {
                variant: 'dark',
                colors: ['255, 255, 255', '224, 242, 254', '186, 230, 253'],
                dotMinRadius: 1.2,
                dotMaxRadius: 3.6,
                crystalChance: 0.25,
                crystalMinRadius: 4.5,
                crystalMaxRadius: 8.5,
                minSpeed: 0.35,
                maxSpeed: isGlobal ? 1.25 : 1.45,
                minDrift: 0.14,
                maxDrift: 0.48,
                wind: 0.1,
                minOpacity: isGlobal ? 0.22 : 0.25,
                maxOpacity: isGlobal ? 0.72 : 0.85,
                densityDivisor: isGlobal ? 13000 : 9500,
                minCount: isGlobal ? 36 : 42,
                maxCount: isGlobal ? 90 : 115,
                glow: true
            };
        }

        return {
            variant: 'light',
            colors: ['59, 130, 246', '14, 165, 233', '99, 102, 241', '100, 116, 139'],
            dotMinRadius: 2.0,
            dotMaxRadius: 4.2,
            crystalChance: 0.42,
            crystalMinRadius: 5.5,
            crystalMaxRadius: 10.5,
            minSpeed: 0.38,
            maxSpeed: isGlobal ? 1.15 : 1.2,
            minDrift: 0.14,
            maxDrift: 0.44,
            wind: 0.08,
            minOpacity: isGlobal ? 0.34 : 0.32,
            maxOpacity: isGlobal ? 0.72 : 0.68,
            densityDivisor: isGlobal ? 15500 : 13500,
            minCount: isGlobal ? 38 : 28,
            maxCount: isGlobal ? 85 : 68,
            glow: false
        };
    }

    function drawCrystal(ctx, x, y, r, rotation, color, opacity, isLight) {
        ctx.save();
        ctx.translate(x, y);
        ctx.rotate(rotation);
        ctx.lineCap = 'round';

        var passes = isLight
            ? [
                { stroke: 'rgba(255, 255, 255, ' + Math.min(0.85, opacity * 0.9).toFixed(3) + ')', width: Math.max(2.2, r * 0.34) },
                { stroke: 'rgba(' + color + ', ' + opacity.toFixed(3) + ')', width: Math.max(1.05, r * 0.15) }
            ]
            : [
                { stroke: 'rgba(' + color + ', ' + opacity.toFixed(3) + ')', width: Math.max(1.0, r * 0.15) }
            ];

        for (var p = 0; p < passes.length; p++) {
            ctx.beginPath();
            ctx.strokeStyle = passes[p].stroke;
            ctx.lineWidth = passes[p].width;

            for (var i = 0; i < 6; i++) {
                ctx.rotate(Math.PI / 3);
                ctx.moveTo(0, 0);
                ctx.lineTo(0, -r);

                var branchY = -r * 0.58;
                var branchLen = r * 0.3;
                ctx.moveTo(0, branchY);
                ctx.lineTo(-branchLen * 0.72, branchY - branchLen * 0.68);
                ctx.moveTo(0, branchY);
                ctx.lineTo(branchLen * 0.72, branchY - branchLen * 0.68);
            }

            ctx.stroke();
        }

        ctx.restore();
    }

    function createSnowLayer(canvas, options, isFixed) {
        var container = isFixed ? document.documentElement : canvas.parentElement;
        if (!container) {
            return null;
        }

        var ctx = canvas.getContext('2d');
        if (!ctx) {
            return null;
        }

        var width = 0;
        var height = 0;
        var dpr = Math.min(window.devicePixelRatio || 1, 2);
        var flakes = [];
        var time = 0;
        var isLight = options.variant === 'light';

        function randomBetween(min, max) {
            return min + Math.random() * (max - min);
        }

        function createFlake(randomY) {
            var depth = Math.random(); // 0 = far, 1 = near
            var isCrystal = Math.random() < options.crystalChance;
            var radius = isCrystal
                ? options.crystalMinRadius + depth * (options.crystalMaxRadius - options.crystalMinRadius)
                : options.dotMinRadius + depth * (options.dotMaxRadius - options.dotMinRadius);

            return {
                x: Math.random() * width,
                y: randomY ? Math.random() * height : -radius - Math.random() * 40,
                radius: radius,
                isCrystal: isCrystal,
                rotation: Math.random() * Math.PI * 2,
                spin: randomBetween(-0.014, 0.014),
                speedY: options.minSpeed + depth * (options.maxSpeed - options.minSpeed),
                driftAmp: randomBetween(options.minDrift, options.maxDrift) * (0.5 + depth * 0.8),
                driftFreq: randomBetween(0.008, 0.022),
                phase: Math.random() * Math.PI * 2,
                opacity: options.minOpacity + depth * (options.maxOpacity - options.minOpacity),
                color: options.colors[Math.floor(Math.random() * options.colors.length)],
                glow: !isCrystal && depth > 0.72 && options.glow
            };
        }

        function resize() {
            if (isFixed) {
                width = Math.max(1, window.innerWidth || document.documentElement.clientWidth || 1);
                height = Math.max(1, window.innerHeight || document.documentElement.clientHeight || 1);
            } else {
                var rect = container.getBoundingClientRect();
                width = Math.max(1, Math.floor(rect.width));
                height = Math.max(1, Math.floor(rect.height));
            }

            canvas.width = Math.floor(width * dpr);
            canvas.height = Math.floor(height * dpr);
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

            var area = width * height;
            var targetCount = Math.min(options.maxCount, Math.max(options.minCount, Math.round(area / options.densityDivisor)));

            if (flakes.length < targetCount) {
                while (flakes.length < targetCount) {
                    flakes.push(createFlake(true));
                }
            } else if (flakes.length > targetCount) {
                flakes.length = targetCount;
            }
        }

        function draw(dt) {
            time += dt;
            ctx.clearRect(0, 0, width, height);

            for (var i = 0; i < flakes.length; i++) {
                var f = flakes[i];
                f.y += f.speedY * dt;
                f.x += (Math.sin(time * f.driftFreq + f.phase) * f.driftAmp + options.wind) * dt;
                f.rotation += f.spin * dt;

                if (f.y > height + f.radius + 14) {
                    flakes[i] = createFlake(false);
                    continue;
                }
                if (f.x > width + f.radius + 14) {
                    f.x = -f.radius - 10;
                } else if (f.x < -f.radius - 14) {
                    f.x = width + f.radius + 10;
                }

                if (f.isCrystal) {
                    drawCrystal(ctx, f.x, f.y, f.radius, f.rotation, f.color, f.opacity, isLight);
                } else if (f.glow) {
                    var gradient = ctx.createRadialGradient(f.x, f.y, 0, f.x, f.y, f.radius * 2.6);
                    gradient.addColorStop(0, 'rgba(' + f.color + ',' + f.opacity.toFixed(3) + ')');
                    gradient.addColorStop(0.45, 'rgba(' + f.color + ',' + (f.opacity * 0.45).toFixed(3) + ')');
                    gradient.addColorStop(1, 'rgba(' + f.color + ',0)');
                    ctx.fillStyle = gradient;
                    ctx.beginPath();
                    ctx.arc(f.x, f.y, f.radius * 2.6, 0, Math.PI * 2);
                    ctx.fill();
                } else if (isLight) {
                    ctx.beginPath();
                    ctx.arc(f.x, f.y, f.radius, 0, Math.PI * 2);
                    ctx.fillStyle = 'rgba(' + f.color + ',' + f.opacity.toFixed(3) + ')';
                    ctx.fill();
                    ctx.lineWidth = 0.8;
                    ctx.strokeStyle = 'rgba(255, 255, 255, ' + Math.min(0.7, f.opacity * 0.85).toFixed(3) + ')';
                    ctx.stroke();
                } else {
                    ctx.fillStyle = 'rgba(' + f.color + ',' + f.opacity.toFixed(3) + ')';
                    ctx.beginPath();
                    ctx.arc(f.x, f.y, f.radius, 0, Math.PI * 2);
                    ctx.fill();
                }
            }
        }

        resize();

        return {
            resize: resize,
            draw: draw
        };
    }

    function initSnowEffect() {
        var layers = [];
        var explicitCanvases = document.querySelectorAll('.auth-snow-canvas');
        var observedContainers = [];

        if (explicitCanvases.length) {
            explicitCanvases.forEach(function (canvas) {
                var variant = canvas.getAttribute('data-snow-variant') || 'dark';
                var layer = createSnowLayer(canvas, getOptions(variant, false), false);
                if (layer) {
                    layers.push(layer);
                    if (canvas.parentElement) {
                        observedContainers.push(canvas.parentElement);
                    }
                }
            });
        } else if (document.body) {
            var globalCanvas = document.createElement('canvas');
            globalCanvas.className = 'global-snow-canvas';
            globalCanvas.setAttribute('aria-hidden', 'true');
            globalCanvas.style.cssText = 'position:fixed;inset:0;width:100%;height:100%;pointer-events:none;z-index:1035;';
            document.body.appendChild(globalCanvas);

            var variant = detectBodyVariant();
            var globalLayer = createSnowLayer(globalCanvas, getOptions(variant, true), true);
            if (globalLayer) {
                layers.push(globalLayer);
            }
        }

        if (!layers.length) {
            return;
        }

        var resizeTimer = null;
        function handleResize() {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(function () {
                for (var i = 0; i < layers.length; i++) {
                    layers[i].resize();
                }
            }, 100);
        }

        window.addEventListener('resize', handleResize);

        if (window.ResizeObserver && observedContainers.length) {
            var observer = new ResizeObserver(handleResize);
            for (var j = 0; j < observedContainers.length; j++) {
                observer.observe(observedContainers[j]);
            }
        }

        var rafId = null;
        var lastTime = performance.now();

        function animate(now) {
            var elapsed = now - lastTime;
            lastTime = now;
            var dt = Math.min(Math.max(elapsed / 16.6667, 0.25), 2.5);

            for (var i = 0; i < layers.length; i++) {
                layers[i].draw(dt);
            }

            rafId = window.requestAnimationFrame(animate);
        }

        function stop() {
            if (rafId !== null) {
                window.cancelAnimationFrame(rafId);
                rafId = null;
            }
        }

        function start() {
            if (rafId === null) {
                lastTime = performance.now();
                rafId = window.requestAnimationFrame(animate);
            }
        }

        document.addEventListener('visibilitychange', function () {
            if (document.hidden) {
                stop();
            } else {
                start();
            }
        });

        start();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initSnowEffect);
    } else {
        initSnowEffect();
    }
})();
