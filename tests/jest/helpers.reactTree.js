const React = require('react');

function collectText(node, acc = []) {
	if (node === null || node === undefined || typeof node === 'boolean') {
		return acc;
	}

	if (typeof node === 'string' || typeof node === 'number') {
		acc.push(String(node));
		return acc;
	}

	if (Array.isArray(node)) {
		node.forEach((child) => collectText(child, acc));
		return acc;
	}

	if (React.isValidElement(node)) {
		collectText(node.props && node.props.children, acc);
	}

	return acc;
}

function collectClickables(node, acc = []) {
	if (!React.isValidElement(node)) {
		if (Array.isArray(node)) {
			node.forEach((child) => collectClickables(child, acc));
		}
		return acc;
	}

	if (typeof node.props?.onClick === 'function') {
		acc.push({
			label: collectText(node.props.children, []).join(' ').trim(),
			onClick: node.props.onClick,
		});
	}

	collectClickables(node.props && node.props.children, acc);
	return acc;
}

module.exports = {
	collectText,
	collectClickables,
};
