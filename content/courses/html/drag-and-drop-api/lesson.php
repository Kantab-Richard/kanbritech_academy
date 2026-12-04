<h2>Understand the topic</h2>
<p>HTML drag and drop uses draggable elements, drag events, and a DataTransfer object. A drop target normally cancels dragover to allow dropping. Dragging is not equally convenient on touch devices or with a keyboard, so offer another way to perform the action. Treat transferred data as untrusted and do not insert it directly as HTML.</p>
<h2>Worked example</h2>
<pre><code>&lt;p id=&quot;item&quot; draggable=&quot;true&quot;&gt;HTML lesson&lt;/p&gt;
&lt;button type=&quot;button&quot; id=&quot;move&quot;&gt;Move lesson to completed&lt;/button&gt;
&lt;section id=&quot;drop&quot; style=&quot;border: 2px dashed #64748b; padding: 1rem;&quot;&gt;&lt;h2&gt;Completed&lt;/h2&gt;&lt;/section&gt;
&lt;script&gt;
const item = document.querySelector(&quot;#item&quot;), target = document.querySelector(&quot;#drop&quot;);
const move = () =&gt; target.append(item);
item.addEventListener(&quot;dragstart&quot;, e =&gt; e.dataTransfer.setData(&quot;text/plain&quot;, item.id));
target.addEventListener(&quot;dragover&quot;, e =&gt; e.preventDefault());
target.addEventListener(&quot;drop&quot;, e =&gt; { e.preventDefault(); if (e.dataTransfer.getData(&quot;text/plain&quot;) === item.id) move(); });
document.querySelector(&quot;#move&quot;).addEventListener(&quot;click&quot;, move);
&lt;/script&gt;</code></pre>
<p>The button and drag interaction perform the same action. The target only accepts the known item identifier rather than arbitrary markup.</p>
<h2>Practice</h2>
<p>Which event normally needs preventDefault to make a drop target accept a drop?</p>
<details><summary>Show a suggested answer</summary><pre><code>dragover. The drop handler should also prevent the default browser action and validate the transferred data.</code></pre></details>
<h2>Common mistake</h2>
<p>Do not make dragging the only way to move an item. Include a keyboard-accessible command.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
