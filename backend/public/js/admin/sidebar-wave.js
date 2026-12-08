(function () {
    const NS = "http://www.w3.org/2000/svg";
    const f = (n) => n.toFixed(1);
    const pt = (p, i) => f(p[i][0]) + " " + f(p[i][1]);
    const curve = (P) =>
        `M${pt(P, 0)} C${pt(P, 1)} ${pt(P, 2)} ${pt(P, 3)} C${pt(P, 4)} ${pt(P, 5)} ${pt(P, 6)}`;
    const mix = (A, B, t) =>
        A.map((a, i) => [
            a[0] + (B[i][0] - a[0]) * t,
            a[1] + (B[i][1] - a[1]) * t,
        ]);

    function shape(A, B) {
        const R = [...B].reverse();
        const c = curve(R);
        return curve(A) + ` L${pt(R, 0)} ` + c.slice(c.indexOf("C")) + " Z";
    }

    function add(parent, tag, attrs) {
        const e = document.createElementNS(NS, tag);
        for (const k in attrs) e.setAttribute(k, attrs[k]);
        parent.appendChild(e);
    }

    function silk(svgId, o) {
        const svg = document.getElementById(svgId);
        if (!svg) return;
        const d = shape(o.A, o.B);

        // soft glow
        add(svg, "path", {
            d,
            fill: o.glow,
            opacity: ".5",
            filter: `url(#${o.blur})`,
        });
        // body
        add(svg, "path", { d, fill: `url(#${o.fill})` });

        // fine lines: start together on one side, fan out on the other
        for (let i = 0; i < o.lines; i++) {
            const t = i / (o.lines - 1);
            add(svg, "path", {
                d: curve(mix(o.A, o.B, Math.pow(t, o.spread))),
                fill: "none",
                stroke: `url(#${o.stroke})`,
                "stroke-width": i === 0 ? 1.1 : 0.55,
                opacity: (0.85 * Math.pow(1 - t, 1.2) + 0.06).toFixed(2),
            });
        }
    }

    silk("sideWave", {
        A: [
            [-20, 395],
            [40, 392],
            [105, 342],
            [160, 265],
            [205, 195],
            [238, 150],
            [270, 105],
        ],
        B: [
            [-20, 400],
            [60, 412],
            [145, 388],
            [190, 350],
            [232, 312],
            [252, 268],
            [270, 235],
        ],
        lines: 26,
        spread: 1.6,
        fill: "sF",
        stroke: "sLn",
        blur: "sB",
        glow: "#267C80",
    });
})();
