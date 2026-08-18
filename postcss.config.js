module.exports = {
    plugins: [
        require('postcss-prefix-selector')({
            prefix: '.bs ',
            transform: function (prefix, selector, prefixedSelector, filePath, rule) {
                if (selector === ':root') {
                    return selector;
                }
                return prefix + selector;
            }
        })
    ]
};
