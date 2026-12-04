<h2>Understand the topic</h2>
<p>The lang attribute identifies the language of content using a language tag. A primary language subtag can be followed by a region or other subtags, such as en-GB. Language metadata helps pronunciation, spelling tools, and processing; it does not translate the content. Mark changes of language on the relevant element and set the overall language on html.</p>
<h2>Worked example</h2>
<pre><code>&lt;table&gt;&lt;caption&gt;Example language tags&lt;/caption&gt;&lt;tr&gt;&lt;th scope=&quot;col&quot;&gt;Tag&lt;/th&gt;&lt;th scope=&quot;col&quot;&gt;Language&lt;/th&gt;&lt;/tr&gt;&lt;tr&gt;&lt;td&gt;en&lt;/td&gt;&lt;td&gt;English&lt;/td&gt;&lt;/tr&gt;&lt;tr&gt;&lt;td&gt;en-GB&lt;/td&gt;&lt;td&gt;English with a United Kingdom regional designation&lt;/td&gt;&lt;/tr&gt;&lt;tr&gt;&lt;td&gt;fr&lt;/td&gt;&lt;td&gt;French&lt;/td&gt;&lt;/tr&gt;&lt;tr&gt;&lt;td&gt;es&lt;/td&gt;&lt;td&gt;Spanish&lt;/td&gt;&lt;/tr&gt;&lt;tr&gt;&lt;td&gt;ar&lt;/td&gt;&lt;td&gt;Arabic&lt;/td&gt;&lt;/tr&gt;&lt;tr&gt;&lt;td&gt;zh-Hans&lt;/td&gt;&lt;td&gt;Chinese written in the Simplified script&lt;/td&gt;&lt;/tr&gt;&lt;/table&gt;
&lt;p&gt;The French greeting is &lt;span lang=&quot;fr&quot;&gt;bonjour&lt;/span&gt;.&lt;/p&gt;</code></pre>
<p>The inline language change applies to bonjour while the surrounding paragraph keeps the document language. Text direction is configured separately with dir.</p>
<h2>Practice</h2>
<p>Write the root element for an English page and a French paragraph within it.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;html lang=&quot;en&quot;&gt;
&lt;!-- ... --&gt;
&lt;p lang=&quot;fr&quot;&gt;Bienvenue&lt;/p&gt;
&lt;!-- ... --&gt;
&lt;/html&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>Do not use a country code alone as if it always names a language. Countries can have multiple languages.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
