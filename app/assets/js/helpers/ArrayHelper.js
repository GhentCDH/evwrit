export const getLength = (data)  => {
    return Array.isArray(data) ? data.length : 0;
}

export const isNotEmpty = (data) => {
    return Array.isArray(data) && data.length !== 0;
}
