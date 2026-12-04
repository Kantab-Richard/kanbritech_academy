<h2>Understand the topic</h2>
<p>Attributes configure elements and connect resources or relationships. Some attributes are global, while others only make sense on specific elements. Attribute names do not necessarily match JavaScript property names exactly. Before adding a constraint, confirm that the element and type support it. Invalid attributes may be ignored without an obvious error.</p>
<h2>Worked example</h2>
<pre><code>&lt;table&gt;&lt;caption&gt;Frequently used element attributes&lt;/caption&gt;&lt;tr&gt;&lt;th scope=&quot;col&quot;&gt;Element&lt;/th&gt;&lt;th scope=&quot;col&quot;&gt;Useful attributes&lt;/th&gt;&lt;/tr&gt;
&lt;tr&gt;&lt;th scope=&quot;row&quot;&gt;a&lt;/th&gt;&lt;td&gt;href, target, rel, download&lt;/td&gt;&lt;/tr&gt;
&lt;tr&gt;&lt;th scope=&quot;row&quot;&gt;img&lt;/th&gt;&lt;td&gt;src, alt, width, height, loading, srcset, sizes&lt;/td&gt;&lt;/tr&gt;
&lt;tr&gt;&lt;th scope=&quot;row&quot;&gt;form&lt;/th&gt;&lt;td&gt;action, method, enctype, autocomplete&lt;/td&gt;&lt;/tr&gt;
&lt;tr&gt;&lt;th scope=&quot;row&quot;&gt;input&lt;/th&gt;&lt;td&gt;type, name, value, required, min, max, pattern, autocomplete&lt;/td&gt;&lt;/tr&gt;
&lt;tr&gt;&lt;th scope=&quot;row&quot;&gt;label&lt;/th&gt;&lt;td&gt;for&lt;/td&gt;&lt;/tr&gt;
&lt;tr&gt;&lt;th scope=&quot;row&quot;&gt;button&lt;/th&gt;&lt;td&gt;type, disabled, form, popovertarget&lt;/td&gt;&lt;/tr&gt;
&lt;tr&gt;&lt;th scope=&quot;row&quot;&gt;iframe&lt;/th&gt;&lt;td&gt;src, srcdoc, title, sandbox, allow, loading&lt;/td&gt;&lt;/tr&gt;
&lt;tr&gt;&lt;th scope=&quot;row&quot;&gt;video&lt;/th&gt;&lt;td&gt;controls, poster, preload, muted, loop&lt;/td&gt;&lt;/tr&gt;&lt;/table&gt;</code></pre>
<p>This table is an authoring aid, not a promise that every attribute applies to every input type or browser version.</p>
<h2>Practice</h2>
<p>Which attributes connect a label to a control and identify its submitted value?</p>
<details><summary>Show a suggested answer</summary><pre><code>label for matches the control id. The control name identifies the submitted value.</code></pre></details>
<h2>Common mistake</h2>
<p>Do not invent attributes for behavior that requires CSS or JavaScript. Use documented attributes with their intended elements.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
