// =====================================
// LIVE CAKE DESIGNER: PREVIEW AND PRICE
// =====================================
// The price shown here is only a preview. The server calculates the final price again.

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('cakeDesignerForm');
    const optionsElement = document.getElementById('cakeDesignerOptions');
    if (!form || !optionsElement) return;

    const options = JSON.parse(optionsElement.textContent);
    const topView = document.getElementById('cakeTop');
    const sideView = document.getElementById('cakeSide');
    const priceElement = document.getElementById('designerPrice');
    const summaryElement = document.getElementById('designerSummary');
    const svgNamespace = 'http://www.w3.org/2000/svg';

    function readDesign() {
        const data = new FormData(form);
        return {
            shape: data.get('shape'),
            size: data.get('size'),
            tiers: Number(data.get('tiers')),
            sponge: data.get('sponge'),
            frosting: data.get('frosting'),
            toppings: data.getAll('toppings[]'),
            message: (data.get('message') || '').trim()
        };
    }

    function calculatePrice(design) {
        let price = options.shapes[design.shape].price
            + options.sizes[design.size].price
            + options.tiers[design.tiers].price
            + options.sponges[design.sponge].price;
        design.toppings.forEach(topping => price += options.toppings[topping].price);
        return price;
    }

    // Makes a colour lighter (amount above 0) or darker (below 0).
    function shade(hex, amount) {
        const target = amount > 0 ? 255 : 0;
        const mix = Math.abs(amount);
        return '#' + [1, 3, 5].map(start => {
            const value = parseInt(hex.slice(start, start + 2), 16);
            return Math.round(value + (target - value) * mix).toString(16).padStart(2, '0');
        }).join('');
    }

    // Outline of a tier seen slightly from above: round, square or heart.
    function outlinePath(type, cx, cy, width, depth) {
        const w = width / 2;
        const d = depth / 2;
        if (type === 'square') {
            const r = d * 0.3;
            return `M${cx - w + r} ${cy - d} H${cx + w - r} Q${cx + w} ${cy - d} ${cx + w} ${cy - d + r} V${cy + d - r} Q${cx + w} ${cy + d} ${cx + w - r} ${cy + d} H${cx - w + r} Q${cx - w} ${cy + d} ${cx - w} ${cy + d - r} V${cy - d + r} Q${cx - w} ${cy - d} ${cx - w + r} ${cy - d} Z`;
        }
        if (type === 'heart') {
            const p = (x, y) => `${cx + (x - 50) / 92 * width} ${cy + (y - 49) / 86 * depth}`;
            return `M${p(50, 92)} C${p(22, 72)} ${p(4, 55)} ${p(4, 32)} C${p(4, 16)} ${p(16, 6)} ${p(30, 6)} C${p(40, 6)} ${p(47, 12)} ${p(50, 20)} C${p(53, 12)} ${p(60, 6)} ${p(70, 6)} C${p(84, 6)} ${p(96, 16)} ${p(96, 32)} C${p(96, 55)} ${p(78, 72)} ${p(50, 92)} Z`;
        }
        return `M${cx - w} ${cy} A${w} ${d} 0 1 0 ${cx + w} ${cy} A${w} ${d} 0 1 0 ${cx - w} ${cy} Z`;
    }

    // Evenly spaced points along the front edge of an outline (used for piping and drip).
    function frontPoints(path, cy, spacing) {
        const element = document.createElementNS(svgNamespace, 'path');
        element.setAttribute('d', path);
        const length = element.getTotalLength();
        const points = [];
        for (let at = 0; at < length; at += spacing) {
            const point = element.getPointAtLength(at);
            if (point.y >= cy - 2) points.push(point);
        }
        return points.sort((a, b) => a.y - b.y);
    }

    // Same "random" positions on the top of the cake every time, so nothing jumps around.
    function spot(index, total, top) {
        const angle = index * 2.399;
        let distance = Math.sqrt((index + 0.6) / total);
        // With a message, toppings move to the edge so the middle stays clear.
        if (top.hasMessage) distance = 0.95 + distance * 0.25;
        return [
            top.cx + Math.cos(angle) * distance * top.width * 0.36,
            top.cy + Math.sin(angle) * distance * top.depth * 0.32
        ];
    }

    const sprinkleColours = ['#FF6F91', '#FFC75F', '#4FC3F7', '#81C784', '#BA68C8', '#FFFFFF'];
    const sprinkle = (x, y, i) => `<rect x="${x}" y="${y}" width="7" height="2.6" rx="1.3" fill="${sprinkleColours[i % sprinkleColours.length]}" transform="rotate(${i * 47} ${x} ${y})"/>`;
    const goldFlake = (x, y, size) => `<polygon points="${x},${y - size} ${x + size},${y - 1} ${x + size * 0.3},${y + size * 0.7} ${x - size * 0.8},${y + 1}" fill="url(#gold)"/>`;

    function toppingsOnTop(design, top) {
        const items = [];
        const add = (y, markup) => items.push({ y, markup });

        if (design.toppings.includes('sprinkles')) {
            for (let i = 0; i < 44; i++) {
                const [x, y] = spot(i, 44, top);
                add(y - 8, sprinkle(x, y, i));
            }
        }
        if (design.toppings.includes('gold-leaf')) {
            for (let i = 0; i < 9; i++) {
                const [x, y] = spot(i * 3 + 1, 30, top);
                add(y - 6, goldFlake(x, y, 6));
            }
        }
        if (design.toppings.includes('edible-flowers')) {
            [3, 11, 19, 26].forEach((index, i) => {
                const [x, y] = spot(index, 30, top);
                const colour = i % 2 ? '#C9A7EB' : '#FF9EBB';
                let flower = '';
                for (let petal = 0; petal < 5; petal++) {
                    const angle = petal * 72;
                    flower += `<ellipse cx="${x}" cy="${y - 10}" rx="4.2" ry="6" fill="${colour}" stroke="${shade(colour, -0.2)}" stroke-width=".6" transform="rotate(${angle} ${x} ${y - 5})"/>`;
                }
                add(y, flower + `<circle cx="${x}" cy="${y - 5}" r="3" fill="#FFD54F"/>`);
            });
        }
        if (design.toppings.includes('fresh-berries')) {
            [0, 4, 8, 13, 17, 23, 28].forEach((index, i) => {
                const [x, y] = spot(index, 30, top);
                if (i % 3 === 2) {
                    add(y, `<circle cx="${x}" cy="${y - 5}" r="6" fill="url(#blueberry)"/><circle cx="${x}" cy="${y - 9}" r="1.6" fill="#1F2A56"/>`);
                } else {
                    add(y, `<path d="M${x} ${y + 2} C${x - 11} ${y - 5} ${x - 9} ${y - 16} ${x} ${y - 13} C${x + 9} ${y - 16} ${x + 11} ${y - 5} ${x} ${y + 2} Z" fill="url(#berry)"/><path d="M${x} ${y - 13} l-6 -3 5 0 1 -4 2 4 5 0 Z" fill="#4C9A45"/><circle cx="${x - 3}" cy="${y - 8}" r="1.6" fill="#fff" opacity=".7"/>`);
                }
            });
        }
        if (design.toppings.includes('macarons')) {
            const colours = ['#F7A8B8', '#B8E0C2', '#D7C3F0'];
            [[-0.27, -0.12], [0, -0.26], [0.27, -0.12]].forEach(([dx, dy], i) => {
                const x = top.cx + dx * top.width;
                const y = top.cy + dy * top.depth;
                const colour = colours[i];
                add(y, `<ellipse cx="${x}" cy="${y - 4}" rx="13" ry="6.5" fill="${shade(colour, -0.12)}"/><rect x="${x - 12}" y="${y - 10}" width="24" height="4" rx="2" fill="#FFF8EC"/><ellipse cx="${x}" cy="${y - 13}" rx="13" ry="7.5" fill="${colour}"/><ellipse cx="${x - 4}" cy="${y - 16}" rx="5" ry="2" fill="#fff" opacity=".55"/>`);
            });
        }

        // Draw the back items first so the front ones overlap them.
        return items.sort((a, b) => a.y - b.y).map(item => item.markup).join('');
    }

    function drawCake(design) {
        const frosting = options.frostings[design.frosting].color;
        const chocolate = '#4A2412';
        const baseWidth = 240 * options.sizes[design.size].scale;
        const depthRatio = { round: 0.34, square: 0.3, heart: 0.56 }[design.shape];
        const tierHeight = design.tiers === 3 ? 48 : design.tiers === 2 ? 58 : 72;
        const standY = 270 + baseWidth * depthRatio / 2;

        let svg = `<defs>
            <linearGradient id="side" gradientUnits="userSpaceOnUse" x1="${160 - baseWidth / 2}" x2="${160 + baseWidth / 2}" y1="0" y2="0">
                <stop offset="0" stop-color="${shade(frosting, -0.3)}"/>
                <stop offset=".3" stop-color="${shade(frosting, 0.12)}"/>
                <stop offset=".55" stop-color="${frosting}"/>
                <stop offset="1" stop-color="${shade(frosting, -0.34)}"/>
            </linearGradient>
            <radialGradient id="topFace" cx=".38" cy=".3" r=".8">
                <stop offset="0" stop-color="${shade(frosting, 0.45)}"/>
                <stop offset="1" stop-color="${shade(frosting, 0.02)}"/>
            </radialGradient>
            <linearGradient id="gold" x1="0" x2="1" y1="0" y2="1">
                <stop offset="0" stop-color="#FFF3B0"/><stop offset=".5" stop-color="#D4AF37"/><stop offset="1" stop-color="#9A7415"/>
            </linearGradient>
            <radialGradient id="berry" cx=".35" cy=".3" r=".75">
                <stop offset="0" stop-color="#FF6B6B"/><stop offset="1" stop-color="#A3121F"/>
            </radialGradient>
            <radialGradient id="blueberry" cx=".35" cy=".3" r=".75">
                <stop offset="0" stop-color="#8EA0E0"/><stop offset="1" stop-color="#26336B"/>
            </radialGradient>
            <filter id="blur" x="-30%" y="-100%" width="160%" height="300%"><feGaussianBlur stdDeviation="6"/></filter>
        </defs>`;

        // Cake stand and soft shadow.
        svg += `<ellipse cx="160" cy="${standY + 24}" rx="${baseWidth / 2 + 16}" ry="9" fill="#5A3825" opacity=".18" filter="url(#blur)"/>
            <path d="M138 ${standY + 2} Q160 ${standY + 16} 140 ${standY + 24} H180 Q160 ${standY + 16} 182 ${standY + 2} Z" fill="#D9C4B5"/>
            <ellipse cx="160" cy="${standY + 3}" rx="${Math.min(156, baseWidth / 2 + 24)}" ry="13" fill="#D9C4B5"/>
            <ellipse cx="160" cy="${standY - 1}" rx="${Math.min(156, baseWidth / 2 + 24)}" ry="13" fill="#F7EDE6"/>`;

        let bottom = 270;
        let top;

        for (let tier = 0; tier < design.tiers; tier++) {
            const width = baseWidth * (1 - 0.27 * tier);
            const depth = width * depthRatio;
            const topY = bottom - tierHeight;

            // Stack many outlines on top of each other to build the side of the cake.
            for (let y = bottom; y > topY; y -= 1.5) {
                svg += `<path d="${outlinePath(design.shape, 160, y, width, depth)}" fill="url(#side)"/>`;
            }
            const topPath = outlinePath(design.shape, 160, topY, width, depth);
            svg += `<path d="${topPath}" fill="url(#topFace)" stroke="#fff" stroke-opacity=".7" stroke-width="1.5"/>`;

            // Piped pearls around the bottom edge.
            frontPoints(outlinePath(design.shape, 160, bottom, width, depth), bottom, 10).forEach(point => {
                svg += `<circle cx="${point.x}" cy="${point.y - 2}" r="4.6" fill="${shade(frosting, 0.3)}" stroke="${shade(frosting, -0.2)}" stroke-width=".7"/>`;
            });

            if (design.toppings.includes('chocolate-drip')) {
                svg += `<path d="${topPath}" fill="${chocolate}"/>`;
                frontPoints(topPath, topY, 11).forEach((point, i) => {
                    const length = 8 + ((i * 37) % 23);
                    svg += `<line x1="${point.x}" y1="${point.y}" x2="${point.x}" y2="${point.y + length}" stroke="${chocolate}" stroke-width="7" stroke-linecap="round"/>`;
                });
                svg += `<ellipse cx="${160 - width * 0.14}" cy="${topY - depth * 0.14}" rx="${width * 0.2}" ry="${depth * 0.1}" fill="#fff" opacity=".18"/>`;
            }
            if (design.toppings.includes('sprinkles')) {
                for (let i = 0; i < 16; i++) {
                    const x = 160 - width * 0.4 + ((i * 53) % 100) / 100 * width * 0.8;
                    svg += sprinkle(x, topY + depth * 0.3 + ((i * 29) % (tierHeight - 16)), i);
                }
            }
            if (design.toppings.includes('gold-leaf')) {
                for (let i = 0; i < 4; i++) {
                    svg += goldFlake(160 - width * 0.36 + i * width * 0.23, topY + depth * 0.4 + ((i * 17) % (tierHeight - 24)), 5);
                }
            }

            top = { cx: 160, cy: topY, width, depth, hasMessage: Boolean(design.message) };
            bottom = topY;
        }

        svg += toppingsOnTop(design, top);
        topView.innerHTML = svg;

        // The message is written on top of the cake. It is added as text, never as HTML.
        if (design.message) {
            // Long messages are split into two lines at the space nearest the middle.
            let lines = [design.message];
            const spaces = [...design.message.matchAll(/ /g)].map(match => match.index);
            if (design.message.length > 16 && spaces.length) {
                const middle = design.message.length / 2;
                const split = spaces.reduce((best, at) => Math.abs(at - middle) < Math.abs(best - middle) ? at : best);
                lines = [design.message.slice(0, split), design.message.slice(split + 1)];
            }

            const longest = Math.max(...lines.map(line => line.length));
            const maxWidth = Math.max(150, top.width * 0.8);
            const fontSize = Math.max(9, Math.min(16, (maxWidth - 16) / (longest * 0.55)));
            const plaqueWidth = Math.min(maxWidth, longest * fontSize * 0.55 + 22);
            const plaqueHeight = lines.length * fontSize * 1.15 + 9;

            const addElement = (name, attributes) => {
                const element = document.createElementNS(svgNamespace, name);
                Object.entries(attributes).forEach(([key, value]) => element.setAttribute(key, value));
                topView.appendChild(element);
                return element;
            };

            // A small top tier gets a raised cake topper, so the toppings stay visible.
            const raised = top.width < 140;
            const centre = raised ? top.cy - plaqueHeight / 2 - 26 : top.cy;
            if (raised) {
                [-22, 22].forEach(dx => addElement('line', { x1: 160 + dx, y1: centre, x2: 160 + dx, y2: top.cy, stroke: '#D4AF37', 'stroke-width': 2.5 }));
            }

            addElement('rect', { x: 160 - plaqueWidth / 2, y: centre - plaqueHeight / 2, width: plaqueWidth, height: plaqueHeight, rx: plaqueHeight / 2.5, fill: '#FFF8EC', stroke: '#D4AF37', 'stroke-width': 2 });

            lines.forEach((line, i) => {
                const y = centre + (i - (lines.length - 1) / 2) * fontSize * 1.15 + fontSize / 3;
                const text = addElement('text', { x: 160, y, 'text-anchor': 'middle', 'font-family': 'Playfair Display, serif', 'font-style': 'italic', 'font-weight': 700, 'font-size': fontSize, fill: '#5A3825' });
                text.textContent = line;
                if (line.length * fontSize * 0.55 > plaqueWidth - 12) {
                    text.setAttribute('textLength', plaqueWidth - 12);
                    text.setAttribute('lengthAdjust', 'spacingAndGlyphs');
                }
            });
        }
    }

    // A cut slice, so the customer can see the sponge flavour and cream layers.
    function drawSlice(design) {
        const frosting = options.frostings[design.frosting].color;
        const sponge = options.sponges[design.sponge].color;
        const icing = design.toppings.includes('chocolate-drip') ? '#4A2412' : shade(frosting, 0.2);
        let svg = `<ellipse cx="150" cy="112" rx="135" ry="13" fill="#F0E2D8"/>
            <polygon points="60,38 215,38 250,18 100,18" fill="${icing}"/>
            <polygon points="215,38 250,18 250,90 215,110" fill="${shade(frosting, -0.2)}"/>
            <rect x="60" y="38" width="155" height="72" fill="${shade(frosting, 0.35)}"/>`;

        [44, 66, 88].forEach((y, layer) => {
            svg += `<rect x="60" y="${y}" width="149" height="17" rx="2" fill="${sponge}"/>`;
            for (let i = 0; i < 24; i++) {
                const x = 66 + ((i * 41 + layer * 13) % 138);
                svg += `<circle cx="${x}" cy="${y + 3 + ((i * 7 + layer) % 12)}" r="1.4" fill="${shade(sponge, i % 2 ? 0.3 : -0.3)}" opacity=".7"/>`;
            }
        });
        svg += `<rect x="209" y="38" width="6" height="72" fill="${frosting}"/><polygon points="60,38 215,38 250,18 100,18" fill="none" stroke="rgba(90,56,37,.25)"/>`;

        sideView.innerHTML = svg;
    }

    function update() {
        const design = readDesign();
        const price = calculatePrice(design);
        // "Other" choices have no fixed price, so they can only be sent as a request.
        const quoteOnly = Boolean(options.sizes[design.size].quote_only || options.sponges[design.sponge].quote_only);
        priceElement.textContent = quoteOnly ? 'Team will quote' : 'Rs. ' + price.toLocaleString('en-PK');
        document.getElementById('addDesignToCart').disabled = quoteOnly;

        const advance = document.getElementById('advanceEstimate');
        const amount = Math.round(price * Number(advance.dataset.percent) / 100);
        advance.textContent = quoteOnly ? '' : '(About Rs. ' + amount.toLocaleString('en-PK') + ' for the design above; the final price may differ.)';

        const toppingNames = design.toppings.map(topping => options.toppings[topping].label);
        summaryElement.textContent = [
            options.shapes[design.shape].label,
            options.sizes[design.size].label,
            options.tiers[design.tiers].label,
            options.sponges[design.sponge].label + ' sponge',
            options.frostings[design.frosting].label + ' frosting',
            toppingNames.length ? toppingNames.join(', ') : 'No toppings'
        ].join(' · ');

        drawCake(design);
        drawSlice(design);

        // Small "pop" so the customer sees the cake change.
        topView.classList.remove('is-updated');
        topView.getBoundingClientRect();
        topView.classList.add('is-updated');
    }

    // Pressing Enter in the request section sends the request instead of adding to the cart.
    document.getElementById('customRequest').addEventListener('keydown', event => {
        if (event.key === 'Enter' && event.target.tagName === 'INPUT') {
            event.preventDefault();
            document.getElementById('sendCakeRequest').click();
        }
    });

    form.addEventListener('change', update);
    form.addEventListener('input', update);
    update();
});
