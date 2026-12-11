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
    const outline = 'rgba(90, 56, 37, .35)';
    const heartPath = 'M50 92 C22 72 4 55 4 32 C4 16 16 6 30 6 C40 6 47 12 50 20 C53 12 60 6 70 6 C84 6 96 16 96 32 C96 55 78 72 50 92 Z';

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

    // Draws one tier outline (round, square or heart) centred on cx, cy.
    function shape(type, cx, cy, half, fill, stroke, strokeWidth) {
        const style = `fill="${fill}" stroke="${stroke}" stroke-width="${strokeWidth}" vector-effect="non-scaling-stroke"`;
        if (type === 'square') {
            return `<rect x="${cx - half}" y="${cy - half}" width="${half * 2}" height="${half * 2}" rx="${half * 0.12}" ${style}/>`;
        }
        if (type === 'heart') {
            const scale = half / 46;
            return `<path d="${heartPath}" transform="translate(${cx - 50 * scale} ${cy - 50 * scale}) scale(${scale})" ${style}/>`;
        }
        return `<circle cx="${cx}" cy="${cy}" r="${half}" ${style}/>`;
    }

    // Same "random" positions every time, so the preview does not jump around.
    function point(index, radius) {
        const angle = index * 2.399;
        const distance = radius * Math.sqrt((index + 0.5) / 30);
        return [150 + Math.cos(angle) * distance, 150 + Math.sin(angle) * distance];
    }

    function drawTopView(design) {
        const frosting = options.frostings[design.frosting].color;
        const baseHalf = 125 * options.sizes[design.size].scale;
        const hasDrip = design.toppings.includes('chocolate-drip');
        let svg = '';
        let topHalf = baseHalf;

        for (let tier = 0; tier < design.tiers; tier++) {
            topHalf = baseHalf * (1 - 0.27 * tier);
            svg += shape(design.shape, 150, 150, topHalf, frosting, hasDrip ? '#4A2A1A' : outline, hasDrip ? 6 : 2);
        }

        const inner = topHalf * 0.62;
        if (design.toppings.includes('sprinkles')) {
            const colours = ['#E9A5A5', '#C58B55', '#8FC9E8', '#F5D76E', '#A3D9B1'];
            for (let i = 0; i < 30; i++) {
                const [x, y] = point(i, inner);
                svg += `<rect x="${x}" y="${y}" width="7" height="2.5" rx="1" fill="${colours[i % colours.length]}" transform="rotate(${i * 47} ${x} ${y})"/>`;
            }
        }
        if (design.toppings.includes('fresh-berries')) {
            for (let i = 0; i < 7; i++) {
                const [x, y] = point(i * 4 + 2, inner);
                svg += `<circle cx="${x}" cy="${y}" r="6" fill="#C0392B"/><circle cx="${x + 2}" cy="${y - 2}" r="1.5" fill="#fff" opacity=".6"/>`;
            }
        }
        if (design.toppings.includes('edible-flowers')) {
            for (let i = 0; i < 4; i++) {
                const [x, y] = point(i * 7 + 5, inner);
                for (let petal = 0; petal < 5; petal++) {
                    const angle = petal * 1.2566;
                    svg += `<circle cx="${x + Math.cos(angle) * 5}" cy="${y + Math.sin(angle) * 5}" r="4" fill="#F7A8C4"/>`;
                }
                svg += `<circle cx="${x}" cy="${y}" r="2.5" fill="#F5D76E"/>`;
            }
        }
        if (design.toppings.includes('gold-leaf')) {
            for (let i = 0; i < 6; i++) {
                const [x, y] = point(i * 5 + 3, inner);
                svg += `<polygon points="${x},${y - 5} ${x + 5},${y} ${x},${y + 4} ${x - 4},${y}" fill="#D4AF37"/>`;
            }
        }
        if (design.toppings.includes('macarons')) {
            const colours = ['#F8CACA', '#C9EBD6', '#DCCDF2', '#FFF3D6'];
            for (let i = 0; i < 10; i++) {
                const angle = (i / 10) * Math.PI * 2;
                const radius = design.shape === 'heart' ? baseHalf * 0.55 : baseHalf * 0.84;
                svg += `<circle cx="${150 + Math.cos(angle) * radius}" cy="${150 + Math.sin(angle) * radius}" r="9" fill="${colours[i % colours.length]}" stroke="${outline}"/>`;
            }
        }

        topView.innerHTML = svg;

        // The message is added as text content so customer input is never treated as HTML.
        if (design.message) {
            const text = document.createElementNS(svgNamespace, 'text');
            text.setAttribute('x', '150');
            text.setAttribute('y', '154');
            text.setAttribute('text-anchor', 'middle');
            text.setAttribute('font-family', 'Playfair Display, serif');
            text.setAttribute('font-size', String(Math.max(10, Math.min(20, 300 / design.message.length))));
            text.setAttribute('fill', design.frosting === 'chocolate' ? '#FFF3D6' : '#5A3825');
            text.textContent = design.message;
            topView.appendChild(text);
        }
    }

    function drawSideView(design) {
        const frosting = options.frostings[design.frosting].color;
        const sponge = options.sponges[design.sponge].color;
        const baseWidth = 230 * options.sizes[design.size].scale;
        const tierHeight = design.tiers === 3 ? 40 : 48;
        const corner = design.shape === 'square' ? 3 : 10;
        let y = 160;
        let svg = `<ellipse cx="150" cy="${y}" rx="${baseWidth / 2 + 18}" ry="8" fill="#EADBD2"/>`;

        for (let tier = 0; tier < design.tiers; tier++) {
            const width = baseWidth * (1 - 0.27 * tier);
            const x = 150 - width / 2;
            y -= tierHeight;
            svg += `<rect x="${x}" y="${y}" width="${width}" height="${tierHeight}" rx="${corner}" fill="${frosting}" stroke="${outline}"/>`;
            // Two sponge layers with cream filling, inside the frosting.
            const layer = (tierHeight - 16) / 2;
            svg += `<rect x="${x + 6}" y="${y + 6}" width="${width - 12}" height="${layer}" fill="${sponge}" opacity=".9"/>`;
            svg += `<rect x="${x + 6}" y="${y + 10 + layer}" width="${width - 12}" height="${layer}" fill="${sponge}" opacity=".9"/>`;
            if (design.toppings.includes('chocolate-drip')) {
                let drip = `M${x} ${y + 2}`;
                for (let dx = 0; dx <= width; dx += 14) {
                    drip += ` L${x + dx} ${y + (dx / 14 % 2 ? 14 : 5)}`;
                }
                svg += `<path d="${drip} L${x + width} ${y} L${x} ${y} Z" fill="#4A2A1A"/>`;
            }
        }

        sideView.innerHTML = svg;
    }

    function update() {
        const design = readDesign();
        const price = calculatePrice(design);
        priceElement.textContent = 'Rs. ' + price.toLocaleString('en-PK');

        const toppingNames = design.toppings.map(topping => options.toppings[topping].label);
        summaryElement.textContent = [
            options.shapes[design.shape].label,
            options.sizes[design.size].label,
            options.tiers[design.tiers].label,
            options.sponges[design.sponge].label + ' sponge',
            options.frostings[design.frosting].label + ' frosting',
            toppingNames.length ? toppingNames.join(', ') : 'No toppings'
        ].join(' · ');

        drawTopView(design);
        drawSideView(design);
    }

    form.addEventListener('change', update);
    form.addEventListener('input', update);
    update();
});
