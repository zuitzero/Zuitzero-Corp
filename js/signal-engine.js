/* =========================================================
   ZUITZERO / SIGNAL ENGINE
   REFACTOR / 001
   BLACK OPS
========================================================= */


/* =========================================================
   01 / CONFIG
========================================================= */

const CONFIG = {

    nodes: {
        desktop: 75,
        mobile: 35,

        microRatio: 0.40,
        standardRatio: 0.50,
        coreRatio: 0.10
    },

    grid: {
        size: 80,
        lineOpacity: 0.22
    },

    connections: {
        distance: 170,
        opacity: 0.18
    },

    mouse: {
        radius: 170,
        force: 0.6
    },

    signals: {
        maxGridSignals: 2,
        maxGridFlows: 3,

        flowInterval: 2500,
        eventInterval: 5000,

        flowSpeed: 3,
        flowLength: 140
    }

};


/* =========================================================
   02 / COLORS
========================================================= */

const COLORS = {

    void: "#050505",

    grid:
        "rgba(39, 39, 43, 0.22)",

    node:
        "#88888F",

    signal:
        "#B6FF00"

};


/* =========================================================
   03 / CANVAS
========================================================= */

const canvas =
    document.getElementById(
        "signalCanvas"
    );

const ctx =
    canvas.getContext(
        "2d"
    );


let width = 0;
let height = 0;


function resizeCanvas() {

    width =
        canvas.width =
        window.innerWidth;

    height =
        canvas.height =
        window.innerHeight;

}


window.addEventListener(
    "resize",
    resizeCanvas
);


resizeCanvas();


/* =========================================================
   04 / ENGINE STATE
========================================================= */

const state = {

    nodes: [],

    gridSignals: [],

    gridFlows: [],

    mouse: {
        x: null,
        y: null
    }

};


/* =========================================================
   05 / UTILITIES
========================================================= */

function random(min, max) {

    return (
        Math.random() *
        (max - min)
    ) + min;

}


function randomInt(min, max) {

    return Math.floor(
        random(min, max + 1)
    );

}


function distance(a, b) {

    const dx =
        a.x - b.x;

    const dy =
        a.y - b.y;

    return Math.sqrt(
        dx * dx +
        dy * dy
    );

}


function clamp(
    value,
    min,
    max
) {

    return Math.max(
        min,
        Math.min(
            max,
            value
        )
    );

}


/* =========================================================
   06 / GRID
========================================================= */

const Grid = {

    draw() {

        ctx.lineWidth = 1;


        /* VERTICAL */

        for (
            let x = 0;
            x < width;
            x += CONFIG.grid.size
        ) {

            ctx.beginPath();

            ctx.moveTo(
                x,
                0
            );

            ctx.lineTo(
                x,
                height
            );

            ctx.strokeStyle =
                COLORS.grid;

            ctx.stroke();

        }


        /* HORIZONTAL */

        for (
            let y = 0;
            y < height;
            y += CONFIG.grid.size
        ) {

            ctx.beginPath();

            ctx.moveTo(
                0,
                y
            );

            ctx.lineTo(
                width,
                y
            );

            ctx.strokeStyle =
                COLORS.grid;

            ctx.stroke();

        }

    }

};


/* =========================================================
   07 / GRID SIGNAL
========================================================= */

class GridSignal {

    constructor() {

        this.x =
            random(
                0,
                width
            );

        this.y =
            random(
                0,
                height
            );


        this.radius = 0;


        this.maxRadius =
            Math.max(
                width,
                height
            ) * 0.25;


        this.speed = 2;


        this.life = 1;

    }


    update() {

        this.radius +=
            this.speed;

        this.life -=
            0.0025;

    }


    draw() {

        const gradient =
            ctx.createRadialGradient(

                this.x,
                this.y,
                0,

                this.x,
                this.y,
                this.radius

            );


        gradient.addColorStop(

            0,

            "rgba(182,255,0,0.10)"

        );


        gradient.addColorStop(

            0.5,

            "rgba(182,255,0,0.025)"

        );


        gradient.addColorStop(

            1,

            "rgba(182,255,0,0)"

        );


        ctx.fillStyle =
            gradient;


        ctx.fillRect(

            0,
            0,
            width,
            height

        );

    }


    isDead() {

        return (

            this.radius >
            this.maxRadius

        );

    }

}


/* =========================================================
   08 / GRID FLOW
========================================================= */

class GridFlow {

    constructor() {

        this.direction =
            Math.random() > 0.5
                ? "horizontal"
                : "vertical";


        this.speed =
            CONFIG.signals.flowSpeed;


        this.length =
            CONFIG.signals.flowLength;


        this.energy = 1;


        if (
            this.direction ===
            "horizontal"
        ) {

            this.y =
                Math.floor(

                    random(
                        0,
                        height /
                        CONFIG.grid.size
                    )

                ) *
                CONFIG.grid.size;


            this.x =
                random(
                    -this.length,
                    width
                );

        }

        else {

            this.x =
                Math.floor(

                    random(
                        0,
                        width /
                        CONFIG.grid.size
                    )

                ) *
                CONFIG.grid.size;


            this.y =
                random(
                    -this.length,
                    height
                );

        }

    }


    update() {

        if (
            this.direction ===
            "horizontal"
        ) {

            this.x +=
                this.speed;

        }

        else {

            this.y +=
                this.speed;

        }


        this.energy -=
            0.0025;

    }


    draw() {

        ctx.beginPath();


        if (
            this.direction ===
            "horizontal"
        ) {

            ctx.moveTo(

                this.x -
                this.length,

                this.y

            );


            ctx.lineTo(

                this.x,

                this.y

            );

        }

        else {

            ctx.moveTo(

                this.x,

                this.y -
                this.length

            );


            ctx.lineTo(

                this.x,

                this.y

            );

        }


        ctx.strokeStyle =

            `rgba(
                182,
                255,
                0,
                ${this.energy * 0.65}
            )`;


        ctx.lineWidth = 1.5;

        ctx.stroke();

    }


    isDead() {

        return (

            this.energy <= 0 ||

            this.x >
                width +
                this.length ||

            this.y >
                height +
                this.length

        );

    }

}


/* =========================================================
   09 / NODE
========================================================= */

class Node {

    constructor(type) {

        this.type = type;


        /* POSITION */

        this.x =
            random(
                0,
                width
            );

        this.y =
            random(
                0,
                height
            );


        /* MOVEMENT */

        let speed;


        if (
            type === "micro"
        ) {

            speed = 0.18;

        }

        else if (
            type === "core"
        ) {

            speed = 0.08;

        }

        else {

            speed = 0.25;

        }


        this.vx =
            random(
                -speed,
                speed
            );

        this.vy =
            random(
                -speed,
                speed
            );


        /* SIZE */

        if (
            type === "micro"
        ) {

            this.radius =
                random(
                    0.4,
                    1.1
                );

        }

        else if (
            type === "core"
        ) {

            this.radius =
                random(
                    3,
                    5
                );

        }

        else {

            this.radius =
                random(
                    1,
                    2.5
                );

        }


        /* ENERGY */

        this.energy = 0;


        /* SIGNAL STATE */

        this.signalTimer = 0;

    }


    update() {

        this.x +=
            this.vx;

        this.y +=
            this.vy;


        /* WRAP */

        if (
            this.x < -20
        ) {

            this.x =
                width + 20;

        }

        if (
            this.x >
            width + 20
        ) {

            this.x = -20;

        }


        if (
            this.y < -20
        ) {

            this.y =
                height + 20;

        }

        if (
            this.y >
            height + 20
        ) {

            this.y = -20;

        }


        /* MOUSE */

        if (

            state.mouse.x !== null &&

            state.mouse.y !== null

        ) {

            const dx =
                this.x -
                state.mouse.x;

            const dy =
                this.y -
                state.mouse.y;


            const mouseDistance =
                Math.sqrt(
                    dx * dx +
                    dy * dy
                );


            if (

                mouseDistance <
                CONFIG.mouse.radius &&

                mouseDistance > 0

            ) {

                const force =

                    (
                        CONFIG.mouse.radius -
                        mouseDistance
                    )
                    /
                    CONFIG.mouse.radius;


                this.x +=

                    (
                        dx /
                        mouseDistance
                    )
                    *
                    force
                    *
                    CONFIG.mouse.force;


                this.y +=

                    (
                        dy /
                        mouseDistance
                    )
                    *
                    force
                    *
                    CONFIG.mouse.force;


                this.energy =

                    clamp(
                        this.energy +
                        0.035,

                        0,

                        1
                    );

            }

        }


        /* ENERGY */

        this.energy *=
            0.985;


        /* SIGNAL */

        if (
            this.signalTimer > 0
        ) {

            this.signalTimer--;

        }

    }


    activate(duration = 100) {

        this.signalTimer =
            duration;

        this.energy = 1;

    }


    draw() {

        ctx.beginPath();


        ctx.arc(

            this.x,
            this.y,

            this.radius +
            this.energy * 2,

            0,
            Math.PI * 2

        );


        if (

            this.energy > 0.18 ||

            this.signalTimer > 0

        ) {

            ctx.fillStyle =
                COLORS.signal;

        }

        else {

            ctx.fillStyle =
                COLORS.node;

        }


        ctx.fill();


        /* CORE RING */

        if (
            this.type === "core"
        ) {

            ctx.beginPath();


            ctx.arc(

                this.x,
                this.y,

                this.radius + 4,

                0,
                Math.PI * 2

            );


            ctx.strokeStyle =
                "rgba(136,136,143,0.25)";


            ctx.lineWidth =
                0.5;


            ctx.stroke();

        }

    }

}


/* =========================================================
   10 / NODE FACTORY
========================================================= */

function createNodes() {

    state.nodes.length = 0;


    const isMobile =
        window.innerWidth < 700;


    const total =
        isMobile

            ? CONFIG.nodes.mobile

            : CONFIG.nodes.desktop;


    const microCount =
        Math.floor(
            total *
            CONFIG.nodes.microRatio
        );


    const standardCount =
        Math.floor(
            total *
            CONFIG.nodes.standardRatio
        );


    const coreCount =
        Math.floor(
            total *
            CONFIG.nodes.coreRatio
        );


    for (
        let i = 0;
        i < microCount;
        i++
    ) {

        state.nodes.push(
            new Node("micro")
        );

    }


    for (
        let i = 0;
        i < standardCount;
        i++
    ) {

        state.nodes.push(
            new Node("standard")
        );

    }


    for (
        let i = 0;
        i < coreCount;
        i++
    ) {

        state.nodes.push(
            new Node("core")
        );

    }

}


createNodes();


/* =========================================================
   11 / CONNECTIONS
========================================================= */

const Connections = {

    draw() {

        const nodes =
            state.nodes;


        for (
            let i = 0;
            i < nodes.length;
            i++
        ) {

            for (
                let j = i + 1;
                j < nodes.length;
                j++
            ) {

                const a =
                    nodes[i];

                const b =
                    nodes[j];


                const d =
                    distance(
                        a,
                        b
                    );


                if (

                    d <
                    CONFIG.connections.distance

                ) {

                    const opacity =

                        1 -
                        (
                            d /
                            CONFIG.connections.distance
                        );


                    ctx.beginPath();


                    ctx.moveTo(
                        a.x,
                        a.y
                    );


                    ctx.lineTo(
                        b.x,
                        b.y
                    );


                    ctx.strokeStyle =

                        `rgba(
                            136,
                            136,
                            143,
                            ${
                                opacity *
                                CONFIG.connections.opacity
                            }
                        )`;


                    ctx.lineWidth =
                        0.5;


                    ctx.stroke();

                }

            }

        }

    }

};


/* =========================================================
   12 / SIGNAL EVENTS
========================================================= */

const Events = {

    triggerNodeWake() {

        if (
            state.nodes.length === 0
        ) {

            return;

        }


        const index =
            randomInt(
                0,
                state.nodes.length - 1
            );


        const node =
            state.nodes[index];


        node.activate();


        Events.createGridSignal();

        Events.createGridFlow();

    },


    createGridSignal() {

        if (

            state.gridSignals.length >=
            CONFIG.signals.maxGridSignals

        ) {

            return;

        }


        state.gridSignals.push(
            new GridSignal()
        );

    },


    createGridFlow() {

        if (

            state.gridFlows.length >=
            CONFIG.signals.maxGridFlows

        ) {

            return;

        }


        state.gridFlows.push(
            new GridFlow()
        );

    }

};


/* =========================================================
   13 / EVENT TIMERS
========================================================= */

setInterval(

    () => {

        Events.createGridFlow();

    },

    CONFIG.signals.flowInterval

);


setInterval(

    () => {

        Events.triggerNodeWake();

    },

    CONFIG.signals.eventInterval

);


/* =========================================================
   14 / MOUSE
========================================================= */

window.addEventListener(

    "mousemove",

    event => {

        state.mouse.x =
            event.clientX;

        state.mouse.y =
            event.clientY;

    }

);


window.addEventListener(

    "mouseleave",

    () => {

        state.mouse.x = null;

        state.mouse.y = null;

    }

);


/* =========================================================
   15 / UPDATE SIGNALS
========================================================= */

function updateSignals() {


    /* GRID SIGNALS */

    for (

        let i =
            state.gridSignals.length - 1;

        i >= 0;

        i--

    ) {

        const signal =
            state.gridSignals[i];


        signal.update();


        if (
            signal.isDead()
        ) {

            state.gridSignals.splice(
                i,
                1
            );

        }

    }


    /* GRID FLOWS */

    for (

        let i =
            state.gridFlows.length - 1;

        i >= 0;

        i--

    ) {

        const flow =
            state.gridFlows[i];


        flow.update();


        if (
            flow.isDead()
        ) {

            state.gridFlows.splice(
                i,
                1
            );

        }

    }

}


/* =========================================================
   16 / UPDATE NODES
========================================================= */

function updateNodes() {

    state.nodes.forEach(

        node => {

            node.update();

        }

    );

}


/* =========================================================
   17 / DRAW SIGNALS
========================================================= */

function drawSignals() {

    state.gridSignals.forEach(

        signal => {

            signal.draw();

        }

    );


    state.gridFlows.forEach(

        flow => {

            flow.draw();

        }

    );

}


/* =========================================================
   18 / MAIN LOOP
========================================================= */

function animate() {

    ctx.clearRect(

        0,
        0,

        width,
        height

    );


    /* BACKGROUND GRID */

    Grid.draw();


    /* SIGNAL LAYER */

    updateSignals();

    drawSignals();


    /* NETWORK */

    updateNodes();

    Connections.draw();


    /* NODES */

    state.nodes.forEach(

        node => {

            node.draw();

        }

    );


    requestAnimationFrame(
        animate
    );

}


/* =========================================================
   19 / START ENGINE
========================================================= */

animate();