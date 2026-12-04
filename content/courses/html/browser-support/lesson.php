<h2>Understand the topic</h2>
<p>Browser support depends on the feature, browser version, device, and context. Basic HTML is widely implemented, but newer attributes and APIs can have gaps. Consult compatibility tables, use feature detection for enhancements, and test the actual target browsers. A polyfill may reproduce some behavior, but it does not automatically provide correct semantics or every native capability.</p>
<h2>Worked example</h2>
<pre><code>&lt;p id=&quot;popover-support&quot; role=&quot;status&quot;&gt;&lt;/p&gt;
&lt;script&gt;
document.querySelector(&quot;#popover-support&quot;).textContent =
  &quot;popover&quot; in HTMLElement.prototype ? &quot;Popover interface detected.&quot; : &quot;Provide a visible help fallback.&quot;;
&lt;/script&gt;</code></pre>
<p>The test checks interface exposure. It does not replace testing actual behavior, keyboard access, and fallback presentation.</p>
<h2>Practice</h2>
<p>Plan a fallback for a browser without the popover feature.</p>
<details><summary>Show a suggested answer</summary><pre><code>Keep essential help available in ordinary content or a details disclosure, and enhance it with a popover only when supported.</code></pre></details>
<h2>Common mistake</h2>
<p>Do not use browser-name sniffing as your first solution. Feature detection and compatibility testing are usually more useful.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
