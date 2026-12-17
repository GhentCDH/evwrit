const arrayToRange = (value) => {
    if ( value ) {
        return {start: value[0], end: value[1]}
    }
    return null;
}

const minMaxToRange = (value) => {
    if ( value ) {
        return {start: value.min, end: value.max}
    }
    return null;
}