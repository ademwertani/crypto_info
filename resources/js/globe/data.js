// What the globe draws. The still pictures (public/images/globe-dots.svg and
// globe-links.svg) show the same points from the starting angle.

/** Evenly spread points on the sphere; LAND says which of them are on land. */
export const POINTS = 14000;

/** One bit per point, lowest bit first. Natural Earth 1:110m, public domain. */
export const LAND =
    'AAAAAAAAABIAQkJYCAgJIQskJIQEhJATEHIABkLIABgIAAdg7MAMHJEjM3MEZszMhZhxEvNm4tnca4tvea1t7v2dp7339v/+ytvf+yt/e+3t/e' +
    '+Vtbv2Vv7+ytv5eytr/+2t/P2Vt/P3Vtbu21v5Oysn5++tnJyVlXJ3VmbOzUm5OysrZ+akzJyRk3JzQn7OzemZOSEv5+aE7Jy5kzNzYn7Ozem5' +
    'OSG35+bk/Jyb23NzUm7Pzen5OTU35+bk3Jya03Nzam7Ozcm5OTU35+b0nJyam3Nyak7Ozek5OTW35+bUnJya23Nzak7Oyak5OTUn42bUnJyaUX' +
    'Fzak7Gzam5OTUj4+TUnJyZUXNyYkbGyeg5PTWj5mTEnJqR0XNyYkbFyIg5NTWn4mTEnJqTk3N6Yk7FyIkZNSMn5uTUnIqREzNqQk7EiIk5NSMm' +
    '5+SEnIoREzNqSk7GiAk5NSMnZuSEnJwRUzNqQkbPyCkZMSOmZsSEnJ4RUzN6QkTNiAkZPSOmZvSEjJoRUzJ6QkzN6AkZNSGmZNSEnJoTUzJqQk' +
    'zJ6CkZNSemZNSUnJJSU3JqQkzJqSk5NSem5BSUmJJTUnJKSkzJKSk5Naek5BSUmJJTUnJKSknJKSgxNaek5BSUmppSUjJKSknJKSgxJaek5BSU' +
    'kpJTUiJKSknBKSk1BaekwBSUkoJSUioKSknBKSklBaek4JSUkoJSUipISkmBqSklBaSk0JSUkgJSUmooSEmBISklBaSmUJCUkgJTUmoqSE2BIS' +
    'ElBaSkUBCQkgpDQkoKSE2hISglBYSkUFCQmgJCQmoKSEmhISA1BYSkVBCQmsJCQGoKCEkhISA1BYSgFBAQmkJCQGoICEUhISA0hYWglBAQikJC' +
    'QGoKCEUhISAUhYSglBAQikJCQAoKCEEpISAEhYSAFFAQikJCQAgICEEpICAEhYSAFFQQgkJCQEgoCAEpoSAUlISAkFAQAkpCQUgoCgUpqSAElI' +
    'WClFAQCkpCQQgoCgUhqSAElISCEFAUAkpCQQgoCAUpqSAElISCEFAQAkpCQQAoCAUlqCAAlKSiAlAQAgpCQQAoCEUFqCAAFKSCAlAQCApAQQAo' +
    'CEUFoCAAFKCCAFAQiApQQQAoCEUFoCAQFaCCAFAUigpAQSAqAAUFoCAQFaCCAFQAigpAQSAqAEUFoAAUFaCiQlQACgpAQSAqQkUFoAAUFaCCQl' +
    'QACopAASEqQkUFoIgUFKGCQlQAiopAASEqQgXFoIAUFIECQlAACopBASEoQAXEoIAcFYECQlBADopBATkoAAXEoIAUFKECQlAACopRASkoAgXE' +
    'oIAUFIECQlAACghRASkoAAXEoAAUFIECUlAACghBASkoAAXEoAAUFYACUlAACghBASgoAAWEoAAUFIIiUFAACghBASgoAAWkoAAUEIIiUFAACg' +
    'hBASgoAEWgoAAUEIKiUFAEikhBASgoAEWhoAAUEYICUFAEikBBASgiAEWhoAgUlYIiUEQEikJBASgiAEWgqAgUlYAiUGQEikJBESgiAEWgiAgU' +
    'hYAiUEQAikARESgqAEWgiAgUhSIiUEQEikARESgKQUWgiAgUgSIiUBSEikARESgKQUWgiAgVgSIiUBSEikARESgCRUSgCAgVgSIiUBSEikAREC' +
    'oCRUSgKAgVgSIgUASOiEARECoCRUCgCAgRgSIgVASKiEARECoCRUCgCBgRgSIgVASKgEARECICRUCgCBgRgSIgVASKgEARMCICRUCgCBABgSIg' +
    'RASKgEARMAICRUCACBABgQIgBASKgEABIAICBUCICBQBgQJABAQKgAABIAICBEAICBQAAQBAIAQIgAAAIAACBIAAABAAAQBAAAQIgAAAIAACBI' +
    'AAABAAAQBAIAQIAAEAIBACAIAAABAAAABAIAAAAAEAIAAAAIAAAAAAAgBAAAQAAIEAAAACAIAAAAAAAgBAAAQAAAEAAAAAAIAAAAAAAgEAAAAA' +
    'AAEAAAAEAgAAAAAAAgAAAAgEAAAAAAAEAAAAAAAAAgAAAAgAAAAAAAAEAAAAEAAAAgAAAAgAAAAAAAAEAAAAEAAAAAAAAAgAAAAAAAAAAIAAEA' +
    'AAAAAAAAgAAAAAAAAAAAAAEAAAAAAAAAgAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA' +
    'AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAQAgIAAAlIAQEFICQkpASQkpESUlpOSUlJSSUlI6Sktr6SktvaWl9fyentfzU35+z8/5eT0/7+f3/L' +
    '7f3/Pzen/fz+/5/b2/v////w==';

/** Financial centres, [longitude, latitude]. Decoration only: the links between them are not data. */
export const HUBS = [
    [-74, 40.7], // New York
    [-122.4, 37.8], // San Francisco
    [-79.4, 43.7], // Toronto
    [-46.6, -23.5], // São Paulo
    [-0.1, 51.5], // London
    [8.5, 47.4], // Zurich
    [8.7, 50.1], // Frankfurt
    [3.4, 6.5], // Lagos
    [36.8, -1.3], // Nairobi
    [18.4, -33.9], // Cape Town
    [55.3, 25.2], // Dubai
    [72.9, 19.1], // Mumbai
    [103.8, 1.35], // Singapore
    [114.2, 22.3], // Hong Kong
    [139.7, 35.7], // Tokyo
    [127, 37.6], // Seoul
    [151.2, -33.9], // Sydney
    [-3.7, 40.4], // Madrid
    [31.2, 30], // Cairo
    [18.1, 59.3], // Stockholm
];

/** Pairs of indexes in HUBS. */
export const LINKS = [
    [0, 4], [0, 5], [0, 1], [0, 3], [1, 14], [2, 6], [4, 10], [4, 18], [5, 10], [5, 7], [6,
    19], [7, 9], [8, 10], [10, 11], [10, 12], [11, 12], [12, 13], [13, 14], [14, 15], [12,
    16], [3, 7], [17, 3], [4, 19], [8, 18], [17, 7], [9, 8],
];
